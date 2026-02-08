import argparse
import sys
import json
import os
import cv2
import numpy as np
import math

class StringArtGenerator:
    def __init__(self, image_path, output_dir, nails=200, lines=3500, strength=30):
        self.image_path = image_path
        self.output_dir = output_dir
        self.nails = nails
        self.max_lines = lines
        self.strength = float(strength) 
        self.size = 800
        
        # State
        self.img_target = None
        self.img_canvas = None
        self.coords = []
        self.mask = None
        self.priority_map = None # Combined weight map
        self.line_cache = {}
        
    def load_and_process_image(self):
        if not os.path.exists(self.image_path):
            print(json.dumps({"status": "error", "message": f"Image not found at {self.image_path}"}))
            sys.exit(1)
            
        img = cv2.imread(self.image_path, cv2.IMREAD_GRAYSCALE)
        if img is None:
            print(json.dumps({"status": "error", "message": f"Could not load image {self.image_path}"}))
            sys.exit(1)
            
        # Crop square
        h, w = img.shape
        min_dim = min(h, w)
        start_x = (w - min_dim) // 2
        start_y = (h - min_dim) // 2
        img = img[start_y:start_y+min_dim, start_x:start_x+min_dim]
        
        # Resize
        img = cv2.resize(img, (self.size, self.size))
        
        # 1. Circular Mask
        Y, X = np.ogrid[:self.size, :self.size]
        center = self.size / 2
        dist_from_center = np.sqrt((X - center)**2 + (Y - center)**2)
        self.mask = dist_from_center <= (center - 2)
        
        # Target: Float 0-255
        self.img_target = img.astype(float)
        self.img_target[~self.mask] = 255.0
        
        # 2. Priority Map Construction
        # A. Edge weighting (Strong)
        # Use slightly lower threshold to pick up nose/mouth better
        edges = cv2.Canny(img, 80, 150) 
        edges = cv2.GaussianBlur(edges, (3, 3), 0) # Less blur, keep it tight
        
        # Normalize edges to 0-1
        edge_weight = edges.astype(float) / 255.0
        
        # B. Region Weighting
        # Reduce importance of very dark areas (hair) slightly to prevent "blobbing"
        # Increase importance of mid-tones (face shading)
        # Target 0=Black, 255=White
        # 0-50: Dark (Hair/Bg) -> Weight 0.8
        # 50-200: Mid (Face) -> Weight 1.2
        # 200-255: Light -> Weight 1.0
        
        region_weight = np.ones_like(self.img_target)
        region_weight[self.img_target < 50] = 0.8
        region_weight[(self.img_target >= 50) & (self.img_target < 200)] = 1.2
        
        # C. Combine
        # Base weight 1.0
        # Edge Boost: up to +30.0 (Huge priority for edges)
        
        self.priority_map = region_weight * (1.0 + (edge_weight * 30.0))
        
        # Canvas: Starts White (255)
        self.img_canvas = np.ones((self.size, self.size), dtype=float) * 255.0

    def generate_nails(self):
        center = self.size / 2
        radius = (self.size / 2) - 5
        self.coords = []
        for i in range(self.nails):
            angle = 2 * math.pi * i / self.nails
            x = int(center + radius * math.cos(angle))
            y = int(center + radius * math.sin(angle))
            self.coords.append((x, y))

    def get_line_coords(self, n1, n2):
        if n1 > n2: n1, n2 = n2, n1
        key = (n1, n2)
        if key in self.line_cache:
            return self.line_cache[key]
            
        p1 = self.coords[n1]
        p2 = self.coords[n2]
        dist = int(np.hypot(p2[0]-p1[0], p2[1]-p1[1]))
        if dist == 0: return (np.array([]), np.array([]))
        
        xs = np.linspace(p1[0], p2[0], dist).astype(int)
        ys = np.linspace(p1[1], p2[1], dist).astype(int)
        
        valid = (xs >= 0) & (xs < self.size) & (ys >= 0) & (ys < self.size)
        res = (xs[valid], ys[valid])
        
        if len(self.line_cache) < 80000: 
            self.line_cache[key] = res
            
        return res

    def run(self):
        self.load_and_process_image()
        self.generate_nails()
        
        path = [0]
        current_nail = 0
        nail_pair_usage = {}
        
        print(json.dumps({"status": "running", "message": "Starting optimization loop..."}))
        
        # Phase Boundaries
        p1_end = int(self.max_lines * 0.15) # Structure (Base)
        p2_end = int(self.max_lines * 0.65) # Definition (Main features)
        # Remaining is p3 (Detail/Refinement)
        
        for l in range(1, self.max_lines + 1):
            best_nail = -1
            best_score = -1e9
            best_line_idx = (None, None)
            
            # Phase Logic
            if l <= p1_end:
                # Phase 1: Structure
                # Allow long lines to fill bulk darkness
                # Low penalties
                edge_mult = 1.0
                length_penalty_base = 0.2
                reuse_penalty_base = 2.0
                min_dist = 20
            elif l <= p2_end:
                # Phase 2: Definition
                # Focus on features
                edge_mult = 2.0
                length_penalty_base = 1.5
                reuse_penalty_base = 10.0
                min_dist = 10
            else:
                # Phase 3: Detail
                # Refine facial features (eyes, nose)
                # Short lines, extreme edge priority
                edge_mult = 5.0
                length_penalty_base = 4.0 # Hate long lines
                reuse_penalty_base = 50.0 # One line per pair usually
                min_dist = 5
                
            for n in range(self.nails):
                if n == current_nail: continue
                
                # Check min distance constraint
                nail_dist = abs(n - current_nail)
                if nail_dist > self.nails // 2: nail_dist = self.nails - nail_dist
                
                if nail_dist < min_dist: continue
                
                # Reuse Penalty
                pair_key = tuple(sorted((current_nail, n)))
                usage_count = nail_pair_usage.get(pair_key, 0)
                
                # Very strict penalty in later phases
                penalty_factor = 1.0 + (usage_count ** 2) * reuse_penalty_base
                
                # Skip if penalty is too high to be worth it
                if penalty_factor > 1000: continue
                
                xs, ys = self.get_line_coords(current_nail, n)
                if len(xs) == 0: continue
                
                # Weights
                # Apply phase edge multiplier
                weights = self.priority_map[ys, xs] * edge_mult
                
                current_vals = self.img_canvas[ys, xs]
                target_vals = self.img_target[ys, xs]
                
                # Error Calculation
                # Improvement = Error_Before - Error_After
                # But we must respect the "Contrast Preservation" rule
                # Don't draw over light areas!
                
                # If target is light (> 200), drawing there is bad.
                # Penalty for darkening light pixels
                
                # Calculate new values
                new_vals = current_vals - self.strength
                
                diff_curr = np.abs(current_vals - target_vals)
                diff_new = np.abs(new_vals - target_vals)
                
                # Weighted Improvement
                raw_improvement = np.sum(weights * (diff_curr - diff_new))
                
                # Length Bias
                # dist_ratio: 0 (close) -> 1 (far)
                dist_ratio = nail_dist / (self.nails / 2)
                
                # Length Penalty
                length_factor = 1.0 + (dist_ratio * length_penalty_base)
                
                final_score = raw_improvement / (penalty_factor * length_factor)
                
                if final_score > best_score:
                    best_score = final_score
                    best_nail = n
                    best_line_idx = (xs, ys)
            
            if best_nail == -1 or best_score <= 0:
                # In phase 3, it's common to run out of "good" lines
                if l > p2_end:
                    pass # Keep trying, maybe a smaller improvement is found
                else:
                    print(f"Stopping early at line {l}")
                    break
                    
            if best_score <= 0: break
                
            xs, ys = best_line_idx
            self.img_canvas[ys, xs] -= self.strength
            
            path.append(best_nail)
            pair_key = tuple(sorted((current_nail, best_nail)))
            nail_pair_usage[pair_key] = nail_pair_usage.get(pair_key, 0) + 1
            current_nail = best_nail

        final_img = np.clip(self.img_canvas, 0, 255).astype(np.uint8)
        output_preview = os.path.join(self.output_dir, 'preview.png')
        cv2.imwrite(output_preview, final_img)
        
        output_json = os.path.join(self.output_dir, 'result.json')
        result = {
            'nails_count': self.nails,
            'path': path,
            'total_lines': len(path) - 1
        }
        with open(output_json, 'w') as f:
            json.dump(result, f)
            
        print(json.dumps({
            "status": "success",
            "lines": len(path)-1,
            "preview_path": output_preview
        }))

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('image_path')
    parser.add_argument('output_dir')
    parser.add_argument('--nails', type=int, default=200)
    parser.add_argument('--lines', type=int, default=3000)
    parser.add_argument('--strength', type=int, default=30) # Default strength slightly up
    
    args = parser.parse_args()
    
    gen = StringArtGenerator(
        args.image_path,
        args.output_dir,
        nails=args.nails,
        lines=args.lines,
        strength=args.strength
    )
    gen.run()

if __name__ == "__main__":
    main()
