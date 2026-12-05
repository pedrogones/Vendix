@props(['name'])

<svg {{ $attributes->class('storefront-icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/> @break
        @case('bag') <path d="M5 8h14l1 13H4L5 8Zm4 1V6a3 3 0 0 1 6 0v3"/> @break
        @case('cart-add') <path d="M2 4h3l2.5 10h11l1-4M14 3v6m-3-3h6"/><circle cx="9" cy="19" r="1.25"/><circle cx="17" cy="19" r="1.25"/> @break
        @case('chat') <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H4l1.6-4.2A8.5 8.5 0 1 1 21 11.5Z"/><path d="M9 12h7"/> @break
        @case('whatsapp') <path d="M20.5 11.7a8.4 8.4 0 0 1-12.5 7.4L4 20l1-3.8a8.4 8.4 0 1 1 15.5-4.5Z"/><path d="M9.2 8.1h1l.8 2.2-.9.8a6 6 0 0 0 2.9 2.8l.8-.9 2.2.9v1a1.3 1.3 0 0 1-1.5 1.2 8.4 8.4 0 0 1-6.5-6.6 1.2 1.2 0 0 1 1.2-1.4Z" fill="currentColor" stroke="none"/> @break
        @case('ticket') <path d="M21 8.5V6H3v2.5a3.5 3.5 0 0 1 0 7V18h18v-2.5a3.5 3.5 0 0 1 0-7ZM14 6v2m0 3v2m0 3v2"/> @break
        @case('receipt') <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6"/> @break
        @case('user') <circle cx="12" cy="8" r="3.5"/><path d="M5 20v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2H5Z"/> @break
        @case('home') <path d="m3 11 9-8 9 8M5 10v10h5v-5h4v5h5V10"/> @break
        @case('previous') <path d="m14 6-6 6 6 6"/> @break
        @case('next') <path d="m10 6 6 6-6 6"/> @break
        @case('pause') <path d="M9 5v14m6-14v14"/> @break
        @case('play') <path d="m9 5 11 7-11 7V5Z"/> @break
        @case('arrow') <path d="M4 12h15m-6-6 6 6-6 6"/> @break
        @case('pin') <path d="M19 10c0 5-7 10-7 10s-7-5-7-10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('phone') <path d="M7 4h3l1 5-2 1a13 13 0 0 0 5 5l1-2 5 1v3a3 3 0 0 1-3 3C10 20 4 14 4 7a3 3 0 0 1 3-3Z"/> @break
        @case('truck') <path d="M3 5h11v12H3zM14 9h4l3 4v4h-7"/><circle cx="7" cy="18" r="2" fill="white"/><circle cx="17" cy="18" r="2" fill="white"/> @break
        @case('close') <path d="m6 6 12 12M6 18 18 6"/> @break
        @case('trash') <path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/> @break
        @case('minus') <path d="M5 12h14"/> @break
        @case('plus') <path d="M5 12h14M12 5v14"/> @break
    @endswitch
</svg>
