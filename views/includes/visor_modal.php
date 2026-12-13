<?php /* Muestra en una ventana modal los enlaces con data-visor="imagen|pdf", sin salir de la página. */ ?>
<div id="visor" class="fixed inset-0 hidden items-center justify-center p-4" style="z-index:1000;background:rgba(0,0,0,.75)" role="dialog" aria-modal="true" aria-labelledby="visor-titulo">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-4xl flex flex-col" style="max-height:92vh">
        <div class="flex justify-between items-center px-4 py-3 border-b border-gray-200">
            <h3 id="visor-titulo" class="text-sm font-bold text-gray-800"></h3>
            <button type="button" id="visor-cerrar" class="px-3 py-1 text-sm font-semibold rounded-md border border-gray-300 text-gray-700" aria-label="Cerrar">&times; Cerrar</button>
        </div>
        <div id="visor-cuerpo" class="p-3 overflow-auto flex justify-center"></div>
    </div>
</div>
<script>
(function () {
    var visor = document.getElementById('visor'), cuerpo = document.getElementById('visor-cuerpo');
    var titulo = document.getElementById('visor-titulo'), cerrar = document.getElementById('visor-cerrar');
    var origen = null;

    function ocultar() {
        visor.classList.add('hidden');
        visor.classList.remove('flex');
        cuerpo.innerHTML = '';
        if (origen) origen.focus();
    }

    document.addEventListener('click', function (e) {
        var enlace = e.target.closest('[data-visor]');
        // Con Ctrl o Shift se respeta la intención de abrirlo aparte.
        if (!enlace || e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        origen = enlace;
        var esPdf = enlace.dataset.visor === 'pdf';
        var elemento = document.createElement(esPdf ? 'iframe' : 'img');
        elemento.src = enlace.href || enlace.dataset.src;
        elemento.title = elemento.alt = enlace.dataset.titulo;
        elemento.style.cssText = esPdf ? 'width:100%;height:78vh;border:0' : 'max-width:100%;max-height:78vh;object-fit:contain';
        titulo.textContent = enlace.dataset.titulo;
        cuerpo.innerHTML = '';
        cuerpo.appendChild(elemento);
        visor.classList.remove('hidden');
        visor.classList.add('flex');
        cerrar.focus();
    });

    cerrar.addEventListener('click', ocultar);
    visor.addEventListener('click', function (e) { if (e.target === visor) ocultar(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !visor.classList.contains('hidden')) ocultar(); });
})();
</script>
