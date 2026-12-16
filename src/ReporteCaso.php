<?php
abstract class ReporteCaso {
    const COLUMNAS=['Planta','Liberadas','Retenidas'];
    abstract function render(array $filas): void;
}
class ReporteVista extends ReporteCaso {
    function render(array $filas): void {
        echo '<table><tr>';
        foreach(self::COLUMNAS as $titulo) echo '<th>'.$titulo.'</th>';
        echo '</tr>';
        foreach($filas as $fila){
            echo '<tr>';
            foreach($fila as $dato) echo '<td>'.h($dato).'</td>';
            echo '</tr>';
        }
        echo '</table>';
        if(!$filas) echo '<p>Sin decisiones para estos filtros.</p>';
    }
}
class ReporteCsv extends ReporteCaso {
    function render(array $filas): void {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="resumen.csv"');
        $out=fopen('php://output','w');
        fwrite($out,"\xEF\xBB\xBF");
        foreach([self::COLUMNAS,...$filas] as $fila) fputcsv($out,$fila,';','"','');
        fclose($out);
    }
}
