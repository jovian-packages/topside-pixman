# jovian/topside-pixman

[Pixman](https://pixman.org) for Venusian Topside: a pixel muxing driver. It converts a painted frame to the pixel format its surface is shown in.

## Requirements

- Linux or macOS on a little-endian machine, PHP 8.4.27+ or 8.5.12+
- ext-pixman 0.11, with pixman 0.42.2 or newer

## Install

```bash
composer require jovian/topside-pixman
```

Name the driver in `config/muxing.php`, or in the environment:

```
PIXEL_MUXERS=pixman
```

Presenting code does not change. `present()` converts a frame when the surface's format is not the painter's.

## Conversions

From premultiplied `ARGB8888`, which every painter paints:

| To | Bytes a pixel |
|---|---|
| `ABGR8888` | 4 |
| `XBGR8888` | 4 |
| `RGB888` | 3 |
| `RGB565` | 2 |

- A target without alpha gets the colors as they were painted, so a clear part of the frame comes out black.
- Pixman works on 32-bit words. Memory whose address or row length is not a multiple of four is refused, and topside then converts into a buffer of its own.

## License

MIT. See [LICENSE](LICENSE).
