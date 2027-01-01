@props(['name', 'class' => 'h-5 w-5'])
@php $icon = (in_array($name, config('money.custom_icons')) ? 'mm-' : 'lucide-').$name; @endphp
{{ svg($icon, $class) }}
