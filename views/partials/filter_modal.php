
<?php
// Simple filter modal: carga categorias y colores para los selects
// Asegurarse de que los modelos estén cargados (puede que la vista se incluya desde páginas
// que no requieren previamente los modelos)
if (!class_exists('LENTESECOMERCE\\MODELS\\Categoria')) {
    require_once __DIR__ . '/../../MODELS/Database.php';
    require_once __DIR__ . '/../../MODELS/Model.php';
    require_once __DIR__ . '/../../MODELS/Categoria.php';
}
if (!class_exists('LENTESECOMERCE\\MODELS\\Color')) {
    require_once __DIR__ . '/../../MODELS/Color.php';
}

use LENTESECOMERCE\MODELS\Categoria;
use LENTESECOMERCE\MODELS\Color;

$catModel = new Categoria();
$colorModel = new Color();
$cats = $catModel->findAll(100);
$colors = $colorModel->findAll(100);
?>
<div id="filterBackdrop" style="position:fixed;inset:0;background:rgba(0,0,0,0.4);display:none;z-index:1060;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:6px;max-width:520px;width:100%;padding:20px;box-shadow:0 6px 24px rgba(0,0,0,0.2);">
        <button id="filterClose" style="position:absolute;right:10px;top:10px;border:0;background:transparent;font-size:18px;">&times;</button>
        <h4>Filtrar productos</h4>
        <?php
        // prefill from GET
        $gq = $_GET['q'] ?? '';
        $gcat = $_GET['categoria_id'] ?? '';
        $gcolors = [];
        if (isset($_GET['color_id'])) {
            if (is_array($_GET['color_id'])) $gcolors = $_GET['color_id']; else $gcolors = [$_GET['color_id']];
        }
        $gmin = $_GET['precio_min'] ?? '';
        $gmax = $_GET['precio_max'] ?? '';
        ?>
        <form method="get" action="index.php" id="filterForm">
            <input type="hidden" name="action" value="list">
            <div class="mb-2">
                <label>Categoria</label>
                <select name="categoria_id" class="form-control">
                    <option value="">-- Todas --</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($gcat == $c['id'])? 'selected':''; ?>><?php echo htmlspecialchars($c['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2">
                <label>Colores</label>
                <div>
                    <?php foreach ($colors as $c): $checked = in_array($c['id'], $gcolors); ?>
                        <label style="margin-right:8px;display:inline-block;">
                            <input type="checkbox" name="color_id[]" value="<?php echo $c['id']; ?>" <?php echo $checked? 'checked':''; ?>> <?php echo htmlspecialchars($c['nombre']); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="row">
                <div class="col">
                    <label>Precio min</label>
                    <input name="precio_min" class="form-control" type="number" step="0.01" value="<?php echo htmlspecialchars($gmin); ?>">
                </div>
                <div class="col">
                    <label>Precio max</label>
                    <input name="precio_max" class="form-control" type="number" step="0.01" value="<?php echo htmlspecialchars($gmax); ?>">
                </div>
            </div>
            <div class="mt-3 d-flex justify-content-between">
                <button type="button" id="clearFilters" class="btn btn-light">Limpiar</button>
                <div>
                    <button type="submit" class="btn btn-primary">Aplicar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
    var openBtn = document.getElementById('openFilter');
    var backdrop = document.getElementById('filterBackdrop');
    var closeBtn = document.getElementById('filterClose');
    if (!openBtn || !backdrop) return;
    openBtn.addEventListener('click', function(e){ e.preventDefault(); backdrop.style.display='flex'; });
    closeBtn.addEventListener('click', function(){ backdrop.style.display='none'; });
    backdrop.addEventListener('click', function(e){ if (e.target===backdrop) backdrop.style.display='none'; });
    var clearBtn = document.getElementById('clearFilters');
    if (clearBtn) {
        clearBtn.addEventListener('click', function(){
            // redirect to unfiltered list
            window.location.href = 'index.php?action=list';
        });
    }
})();
</script>
