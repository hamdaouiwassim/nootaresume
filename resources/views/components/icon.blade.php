@props(['name', 'size' => 16, 'class' => '', 'style' => '', 'solid' => false])
@php
  $variant = $solid ? 'solid' : 'regular';
  $path = public_path("images/icons/iconoir/{$variant}/{$name}.svg");
  $svg = is_file($path) ? file_get_contents($path) : '';
  if ($svg) {
    $svg = preg_replace('/\s+width="24"\s+height="24"/', '', $svg, 1);
    $attrs = ' width="' . e($size) . '" height="' . e($size) . '" aria-hidden="true"';
    if ($class !== '') {
      $attrs .= ' class="' . e($class) . '"';
    }
    if ($style !== '') {
      $attrs .= ' style="' . e($style) . '"';
    }
    $svg = preg_replace('/<svg\b/', '<svg' . $attrs, $svg, 1);
  }
@endphp
{!! $svg !!}

