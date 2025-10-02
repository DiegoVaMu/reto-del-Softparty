
<?php
session_start();
require_once('fpdf/fpdf.php');

// Procesar facturación desde registros.php
if (isset($_GET['facturar'])) {
    $i = intval($_GET['facturar']);
    if (isset($_SESSION['vehiculos'][$i])) {
        $vehiculo = $_SESSION['vehiculos'][$i];
        $usuario = null;
        foreach ($_SESSION['usuarios'] as $u) {
            if (($u['documento'] ?? '') == ($vehiculo['documento'] ?? '')) {
                $usuario = $u;
                break;
            }
        }
        $hora_entrada = isset($vehiculo['hora_entrada']) ? strtotime($vehiculo['hora_entrada']) : time();
        $hora_salida = time();
        $horas = ceil(($hora_salida - $hora_entrada) / 3600);
        $tarifa = 2000;
        $total = $horas * $tarifa;

        if (!headers_sent()) {
            $pdf = new FPDF();
            $pdf->AddPage();
            $pdf->SetFont('Arial','B',16);
            $pdf->Cell(0,10,'Factura Parqueadero',0,1,'C');
            $pdf->SetFont('Arial','',12);
            $pdf->Cell(0,10,'Nombre: '.($usuario['nombre'] ?? ''),0,1);
            $pdf->Cell(0,10,'Documento: '.($usuario['documento'] ?? ''),0,1);
            $pdf->Cell(0,10,'Contacto: '.($usuario['contacto'] ?? ''),0,1);
            $pdf->Cell(0,10,'Placa: '.($vehiculo['placa'] ?? ''),0,1);
            $pdf->Cell(0,10,'Tipo de Vehiculo: '.($vehiculo['tipo'] ?? ''),0,1);
            $pdf->Cell(0,10,'Marca: '.($vehiculo['marca'] ?? ''),0,1);
            $pdf->Cell(0,10,'Color: '.($vehiculo['color'] ?? ''),0,1);
            $pdf->Cell(0,10,'Modelo: '.($vehiculo['modelo'] ?? ''),0,1);
            $pdf->Cell(0,10,'Observaciones: '.($vehiculo['observaciones'] ?? ''),0,1);
            $pdf->Cell(0,10,'Hora de Entrada: '.($vehiculo['hora_entrada'] ?? ''),0,1);
            $pdf->Cell(0,10,'Hora de Salida: '.date('Y-m-d H:i:s', $hora_salida),0,1);
            $pdf->Cell(0,10,'Tiempo: '.$horas.' hora(s)',0,1);
            $pdf->Cell(0,10,'Valor por hora: $'.$tarifa,0,1);
            $pdf->Cell(0,10,'Total a pagar: $'.$total,0,1);
            $pdf->Output('I', 'factura_'.($vehiculo['placa'] ?? '').'.pdf');
            $_SESSION['vehiculos'][$i]['facturado'] = true;
            exit;
        } else {
            echo "No se puede generar el PDF porque ya se envió salida al navegador.";
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registros de Parqueadero</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f8fb; }
        h1 { color: #2a3d66; font-weight: 700; }
        .table th { background: #2a3d66 !important; color: #fff !important; }
        .table td, .table th { vertical-align: middle; }
    </style>
</head>
<body>
    <div class="container py-5">
        <h1 class="mb-4 text-center">Registros de Parqueadero</h1>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-secondary">
                    <tr>
                        <th>Placa</th>
                        <th>Tipo</th>
                        <th>Marca</th>
                        <th>Color</th>
                        <th>Modelo</th>
                        <th>Observaciones</th>
                        <th>Hora de Entrada</th>
                        <th>Documento Usuario</th>
                        <th>Facturado</th>
                        <th>Factura</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['vehiculos'] ?? [] as $i => $vehiculo): ?>
                    <tr>
                        <td><?= htmlspecialchars($vehiculo['placa'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['tipo'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['marca'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['color'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['modelo'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['observaciones'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['hora_entrada'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['documento'] ?? '') ?></td>
                        <td>
                            <?php if (!empty($vehiculo['facturado'])): ?>
                                <span class="badge bg-success">Sí</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">No</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (empty($vehiculo['facturado'])): ?>
                                <a href="?facturar=<?= $i ?>" class="btn btn-success btn-sm">Facturar PDF</a>
                            <?php else: ?>
                                <span class="badge bg-secondary">Facturado</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="text-center mt-4">
            <a href="index.php" class="btn btn-primary">Volver al registro</a>
        </div>
    </div>
</body>
</html>