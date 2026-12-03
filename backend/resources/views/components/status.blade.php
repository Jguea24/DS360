@props(['on', 'yes' => 'Publicado', 'no' => 'Borrador'])
<span @class(['status', 'status-on' => $on])>{{ $on ? $yes : $no }}</span>
