<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessStringArtJob implements ShouldQueue
{
    use Queueable;

    protected $project;

    /**
     * Create a new job instance.
     */
    public function __construct(\App\Models\Project $project)
    {
        $this->project = $project;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->project->update(['status' => 'processing']);

        $inputPath = storage_path('app/public/' . $this->project->original_image_path);
        $outputDir = storage_path('app/public/projects/' . $this->project->id); // Store outputs here
        
        // Ensure output dir exists
        if (!file_exists($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $pythonScript = base_path('python/art_generator.py');
        $nailCount = $this->project->nail_count;

        // Command: python python/art_generator.py <input> <output_dir> --nails <N>
        $command = "python \"{$pythonScript}\" \"{$inputPath}\" \"{$outputDir}\" --nails {$nailCount}";

        $output = [];
        $returnVar = 0;
        
        // Execute
        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            $this->project->update(['status' => 'failed']);
            \Log::error("String Art Job Failed: " . implode("\n", $output));
            return;
        }

        // Parse last line of output for JSON
        $lastLine = end($output);
        $result = json_decode($lastLine, true);

        if (!$result || ($result['status'] ?? '') !== 'success') {
            $this->project->update(['status' => 'failed']);
             \Log::error("String Art Job JSON Error: " . $lastLine);
            return;
        }

        // Update project with paths
        // Python returns absolute paths, but we want relative to public disk or storage
        // Actually, let's just use what we know.
        // We saved to 'storage/app/public/projects/{id}/...'
        
        // The script returns absolute paths like C:\...\storage\...\preview.png
        // We want 'projects/{id}/preview.png' for the DB if we use Storage facade, 
        // or just the public path if we symlink.
        
        // Let's assume we will symlink storage/app/public to public/storage
        // So we want the path relative to 'storage/app/public'
        
        $previewRelative = 'projects/' . $this->project->id . '/preview.png';
        $dataRelative = 'projects/' . $this->project->id . '/result.json';

        $this->project->update([
            'status' => 'completed',
            'preview_image_path' => $previewRelative,
            'data_file_path' => $dataRelative,
        ]);
    }
}
