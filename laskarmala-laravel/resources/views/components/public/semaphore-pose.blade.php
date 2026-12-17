@props(['pose', 'label' => 'Posisi semaphore'])
@php
    $shoulderY = 96;
    $armLength = 50;
    $staffLength = 20;
    $rightShoulder = ['x' => 141, 'y' => $shoulderY];
    $leftShoulder = ['x' => 159, 'y' => $shoulderY];

    $rightHand = [
        'x' => $rightShoulder['x'] + $pose['right']['x'] * $armLength,
        'y' => $rightShoulder['y'] + $pose['right']['y'] * $armLength,
    ];
    $leftHand = [
        'x' => $leftShoulder['x'] + $pose['left']['x'] * $armLength,
        'y' => $leftShoulder['y'] + $pose['left']['y'] * $armLength,
    ];
    $rightFlag = [
        'x' => $rightHand['x'] + $pose['right']['x'] * $staffLength,
        'y' => $rightHand['y'] + $pose['right']['y'] * $staffLength,
        'angle' => rad2deg(atan2($pose['right']['y'], $pose['right']['x'])),
    ];
    $leftFlag = [
        'x' => $leftHand['x'] + $pose['left']['x'] * $staffLength,
        'y' => $leftHand['y'] + $pose['left']['y'] * $staffLength,
        'angle' => rad2deg(atan2($pose['left']['y'], $pose['left']['x'])),
    ];
@endphp
<svg viewBox="0 0 300 270" role="img" aria-label="{{ $label }}" class="mx-auto block h-auto w-full max-w-[20rem]" xmlns="http://www.w3.org/2000/svg">
    <title>{{ $label }}</title>

    {{-- Lengan hitam berada di belakang tubuh dan bergerak mandiri mengikuti pose sumber. --}}
    <g fill="none" stroke="#111827" stroke-linecap="round" stroke-linejoin="round" stroke-width="6">
        <path d="M{{ $rightShoulder['x'] }} {{ $rightShoulder['y'] }}L{{ $rightHand['x'] }} {{ $rightHand['y'] }}" />
        <path d="M{{ $leftShoulder['x'] }} {{ $leftShoulder['y'] }}L{{ $leftHand['x'] }} {{ $leftHand['y'] }}" />
    </g>

    {{-- Siluet sederhana menyerupai figur pada bagan rujukan. --}}
    <circle cx="150" cy="42" r="12" fill="#111827" />
    <path d="M141 60Q150 56 159 60L164 151H136Z" fill="#111827" />
    <path d="M138 148L134 241H145L150 166L155 241H166L162 148Z" fill="#111827" />

    {{-- Tongkat keluar dari sarung tangan dan berlanjut ke tepi bendera. --}}
    <g fill="none" stroke="#111827" stroke-linecap="butt" stroke-width="2.5">
        <path d="M{{ $rightHand['x'] }} {{ $rightHand['y'] }}L{{ $rightFlag['x'] }} {{ $rightFlag['y'] }}" />
        <path d="M{{ $leftHand['x'] }} {{ $leftHand['y'] }}L{{ $leftFlag['x'] }} {{ $leftFlag['y'] }}" />
    </g>

    {{-- Tanda kecil pada telapak menjaga identitas anatomi tanpa mewarnai lengan. --}}
    <g stroke="#111827" stroke-width="1">
        <circle cx="{{ $rightHand['x'] }}" cy="{{ $rightHand['y'] }}" r="4.5" fill="#2563eb" />
        <circle cx="{{ $leftHand['x'] }}" cy="{{ $leftHand['y'] }}" r="4.5" fill="#dc2626" />
    </g>

    {{-- Sudut (0,0) adalah titik sambungan: tongkat berhenti di sudut dan kain mengisi kuadran di luarnya. --}}
    <g transform="translate({{ $rightFlag['x'] }} {{ $rightFlag['y'] }}) rotate({{ $rightFlag['angle'] }})" stroke="#111827" stroke-width="1.2" stroke-linejoin="round">
        <path d="M0 0H22L22 22Z" fill="#dc2626" />
        <path d="M0 0V22H22Z" fill="#facc15" />
        <path d="M0 0H22V22H0Z" fill="none" />
        <path d="M0 0L22 22" fill="none" />
    </g>
    <g transform="translate({{ $leftFlag['x'] }} {{ $leftFlag['y'] }}) rotate({{ $leftFlag['angle'] }})" stroke="#111827" stroke-width="1.2" stroke-linejoin="round">
        <path d="M0 0H22L22 22Z" fill="#dc2626" />
        <path d="M0 0V22H22Z" fill="#facc15" />
        <path d="M0 0H22V22H0Z" fill="none" />
        <path d="M0 0L22 22" fill="none" />
    </g>
</svg>
