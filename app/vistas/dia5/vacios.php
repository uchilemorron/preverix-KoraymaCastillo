<section class="pv-panel">
    <h2><span class="pv-icono ambar"><?=$icono('alerta')?></span>Vacíos y tareas correctivas</h2>
    <p class="pv-aviso"><?=e($datos['auditoria']['mensaje'])?></p>
    <p><?=e($datos['auditoria']['limitaciones'])?></p>
    <?php if($datos['auditoria']['vacios']): ?>
    <div class="tabla-contenedor pv-tareas">
        <table>
            <thead><tr><th>Familia y nivel</th><th>Estado y motivo</th><th>Tarea correctiva</th></tr></thead>
            <tbody>
            <?php foreach($datos['auditoria']['vacios'] as $v): ?>
                <tr>
                    <td><strong><?=e($familias[$v['familia_funcional']]??$v['familia_funcional'])?></strong><br><?=e($niveles[$v['nivel']]??$v['nivel'])?></td>
                    <td><span class="pv-chip ambar"><?=e($v['estado'])?></span><br><?=e($v['motivo'])?></td>
                    <td><?=e($v['tarea_correctiva'])?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
