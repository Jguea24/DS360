@props(['section', 'item'])
{{-- Acciones de una película o serie en la lista --}}
<div class="row-actions">
    @if ($item->trashed())
        <x-action :action="route('admin.'.$section.'.restore', $item->id)">Restaurar</x-action>
    @else
        <x-action :action="route('admin.'.$section.'.toggle', $item->id)" :aria-label="($item->status === 'published' ? 'Retirar ' : 'Publicar ').$item->title">{{ $item->status === 'published' ? 'Retirar' : 'Publicar' }}</x-action>
        <x-action :action="route('admin.'.$section.'.destroy', $item->id)" method="delete" danger :confirm="'¿Archivar «'.$item->title.'»? Dejará de verse en el catálogo.'" aria-label="Archivar {{ $item->title }}">Archivar</x-action>
    @endif
</div>
