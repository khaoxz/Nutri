<div class="relative h-64 w-full sm:h-72">
    <canvas id="{{ $id }}" role="img" aria-label="{{ $label ?? 'Gráfica' }}"></canvas>
</div>
<script type="application/json" data-chart-config="{{ $id }}">{!! json_encode($config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
