<div class="mod-tad-themes">
    <{include file="$xoops_rootpath/modules/tad_themes/templates/op_`$now_op`.tpl"}>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var tooltipTargets = document.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"]');
        if (window.bootstrap && typeof window.bootstrap.Tooltip === 'function') {
            tooltipTargets.forEach(function(el) {
                window.bootstrap.Tooltip.getOrCreateInstance(el);
            });
        } else if ($.fn && typeof $.fn.tooltip === 'function') {
            $('[data-bs-toggle="tooltip"], [data-toggle="tooltip"]').tooltip();
        }
    });
</script>
