{{-- Print auto-close: auto-prints (when $autoPrint), then closes this
     tab after printing so the user lands back on the page they came
     from. If the browser refuses to close the tab, a slim fallback
     bar appears with a Close button (never printed). --}}
<div id="print-fallback-bar" style="display:none;position:fixed;top:0;left:0;right:0;z-index:9999;background:#4c0519;color:#fff;padding:10px 16px;align-items:center;justify-content:space-between;gap:12px;font-family:Arial,sans-serif">
    <span>Printing finished — you may close this tab.</span>
    <button type="button" onclick="window.close()" style="background:#e11d48;color:#fff;border:0;border-radius:8px;padding:8px 18px;font-weight:700;cursor:pointer">Close Tab</button>
</div>
<style>
    @media print {
        #print-fallback-bar { display: none !important; }
    }
</style>
<script>
    (function () {
        var autoPrint = {{ ! empty($autoPrint) ? 'true' : 'false' }};

        window.addEventListener('afterprint', function () {
            setTimeout(function () {
                window.close();
                setTimeout(function () {
                    var bar = document.getElementById('print-fallback-bar');
                    if (bar) { bar.style.display = 'flex'; }
                }, 600);
            }, 300);
        });

        if (autoPrint) {
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 300);
            });
        }
    })();
</script>
