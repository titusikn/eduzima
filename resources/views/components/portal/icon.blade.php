@props(['name' => 'home', 'class' => 'h-5 w-5 shrink-0 opacity-80'])

<x-dynamic-component :component="'heroicon-o-' . $name" {{ $attributes->merge(['class' => $class]) }} />
