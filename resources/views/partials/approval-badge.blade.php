@php $colour = ['approved' => 'success', 'pending' => 'warning', 'rejected' => 'danger'][$status] ?? 'secondary'; @endphp
<span class="badge text-bg-{{ $colour }}">{{ ucfirst($status) }}</span>
