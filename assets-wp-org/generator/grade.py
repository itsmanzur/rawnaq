"""Tone the CC0 house photo (rawnaq/assets/img/library/hill.webp) to neutral walls, walnut shutters kept."""
import sys
import numpy as np
from PIL import Image
a = np.asarray(Image.open(sys.argv[1]).convert('RGB')).astype('float32')
l = a @ np.array([.299, .587, .114], 'float32')
warm = np.clip((a[..., 0] - a[..., 2] - 14) / 30, 0, 1)[..., None]
wall = l[..., None] * np.array([1.012, 1.0, .978], 'float32')
Image.fromarray(np.clip(a * warm + wall * (1 - warm), 0, 255).astype('uint8')).save(sys.argv[2], quality=95)
