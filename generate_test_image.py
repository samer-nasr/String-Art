import cv2
import numpy as np

# Create a black image
img = np.zeros((500, 500), dtype=np.uint8)

# Draw a white circle
cv2.circle(img, (250, 250), 200, 255, -1)

# Draw a black rectangle inside
cv2.rectangle(img, (150, 150), (350, 350), 0, -1)

# Save
cv2.imwrite('test_image.png', img)
print("Created test_image.png")
