<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once('fpdf/fpdf.php');

// --- LIMPIEZA DE DATOS ANTIGUOS (opcional) ---
if (isset($_GET['reset'])) {
    $_SESSION['usuarios'] = [];
    $_SESSION['vehiculos'] = [];
}

// Eliminar registro de vehículo
if (isset($_GET['eliminar'])) {
    $i = intval($_GET['eliminar']);
    if (isset($_SESSION['vehiculos'][$i])) {
        array_splice($_SESSION['vehiculos'], $i, 1);
    }
}

// Inicializar arrays si no existen
if (!isset($_SESSION['usuarios'])) $_SESSION['usuarios'] = [];
if (!isset($_SESSION['vehiculos'])) $_SESSION['vehiculos'] = [];

// Procesar formulario combinado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_todo'])) {
    $nombre = $_POST['nombre'] ?? '';
    $documento = $_POST['documento'] ?? '';
    $contacto = $_POST['contacto'] ?? '';
    $placa = $_POST['placa'] ?? '';
    $tipo = $_POST['tipo'] ?? '';
    $marca = $_POST['marca'] ?? '';
    $color = $_POST['color'] ?? '';
    $modelo = $_POST['modelo'] ?? '';
    $observaciones = $_POST['observaciones'] ?? '';
    $hora_entrada = date('Y-m-d H:i:s');

    // Registrar usuario si no existe
    $usuario_encontrado = false;
    foreach ($_SESSION['usuarios'] as $u) {
        if (($u['documento'] ?? '') == $documento) {
            $usuario_encontrado = true;
            break;
        }
    }
    if (!$usuario_encontrado && $nombre && $documento && $contacto) {
        $_SESSION['usuarios'][] = [
            'nombre' => $nombre,
            'documento' => $documento,
            'contacto' => $contacto
        ];
        $usuario_registrado = true;
    }

    // Registrar vehículo si todos los datos están completos y usuario existe
    if ($placa && $tipo && $documento && ($usuario_encontrado || $usuario_registrado)) {
        $_SESSION['vehiculos'][] = [
            'placa' => $placa,
            'tipo' => $tipo,
            'marca' => $marca,
            'color' => $color,
            'modelo' => $modelo,
            'observaciones' => $observaciones,
            'hora_entrada' => $hora_entrada,
            'documento' => $documento,
            'facturado' => false
        ];
        $vehiculo_registrado = true;
    } elseif (!$usuario_encontrado && !$usuario_registrado) {
        $todo_error = "Debe registrar el usuario primero.";
    }
}

// Procesar facturación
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
    <title>Gestión de Parqueadero</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #e0eafc 0%, #cfdef3 100%);
        }
        .card {
            border-radius: 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
        }
        h1, h2 {
            color: #2a3d66;
            font-weight: 700;
        }
        .btn-primary {
            background: #2a3d66;
            border: none;
        }
        .btn-success {
            background: #4bb543;
            border: none;
        }
        .btn-danger {
            background: #d9534f;
            border: none;
        }
        .form-label {
            font-weight: 600;
            color: #2a3d66;
        }
        input, select, textarea {
            border-radius: 8px !important;
        }
        .badge.bg-secondary {
            background: #b0b8c1 !important;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <h1 class="mb-4 text-center">Gestión de Parqueadero</h1>
        <div class="text-center mb-4">
            <a href="registros.php" class="btn btn-info">Ver registros</a>
        </div>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow mb-4">
                    <div class="card-body">
                        <form method="post">
                        
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="mb-2">Datos del Usuario</h5>
                                    <div class="mb-3">
                                        <label class="form-label">Nombre Completo</label>
                                        <input type="text" name="nombre" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Documento de Identidad</label>
                                        <input type="text" name="documento" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Número de Contacto</label>
                                        <input type="text" name="contacto" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="mb-2">Datos del Vehículo</h5>
                                    <div class="mb-3">
                                        <label class="form-label">Placa</label>
                                        <input type="text" name="placa" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tipo de Vehículo</label>
                                        <select name="tipo" class="form-select" required>
                                            <option value="">Seleccione...</option>
                                            <option value="Carro">Carro</option>
                                            <option value="Moto">Moto</option>
                                            <option value="Bicicleta">Bicicleta</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Marca</label>
                                        <input type="text" name="marca" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Color</label>
                                        <input type="text" name="color" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Modelo</label>
                                        <input type="text" name="modelo" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Observaciones</label>
                                        <textarea name="observaciones" class="form-control"></textarea>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="registrar_todo" class="btn btn-primary w-100 mt-3">Registrar</button>
                        </form>
                        <?php if (!empty($todo_error)): ?>
                            <div class="alert alert-danger mt-3"><?= $todo_error ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- ALERTA JS -->
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!empty($usuario_registrado)): ?>
                setTimeout(function() {
                    let alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3';
                    alertDiv.style.zIndex = '9999';
                    alertDiv.innerHTML = '¡Usuario registrado exitosamente!<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                    document.body.appendChild(alertDiv);
                    setTimeout(() => alertDiv.remove(), 3500);
                }, 300);
            <?php endif; ?>
            <?php if (!empty($vehiculo_registrado)): ?>
                setTimeout(function() {
                    let alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3';
                    alertDiv.style.zIndex = '9999';
                    alertDiv.innerHTML = '¡Vehículo registrado exitosamente!<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                    document.body.appendChild(alertDiv);
                    setTimeout(() => alertDiv.remove(), 3500);
                }, 300);
            <?php endif; ?>
        });
        </script>
        <h2 class="mt-5 mb-3">Vehículos en el Parqueadero</h2>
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
                        <th>Tiempo (horas)</th>
                        <th>Valor</th>
                        <th>Factura</th>
                        <th>Eliminar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['vehiculos'] as $i => $vehiculo): 
                        $hora_entrada = isset($vehiculo['hora_entrada']) ? strtotime($vehiculo['hora_entrada']) : 0;
                        $hora_actual = time();
                        $horas = $hora_entrada ? ceil(($hora_actual - $hora_entrada) / 3600) : 0;
                        $tarifa = 2000;
                        $total = $horas * $tarifa;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($vehiculo['placa'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['tipo'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($vehiculo['marca'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['color'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['modelo'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['observaciones'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['hora_entrada'] ?? '') ?></td>
                        <td><?= htmlspecialchars($vehiculo['documento'] ?? '') ?></td>
                        <td><?= $horas ?></td>
                        <td>$<?= number_format($total) ?></td>
                        <td>
                            <?php if (empty($vehiculo['facturado'])): ?>
                                <a href="?facturar=<?= $i ?>" class="btn btn-success btn-sm">Facturar PDF</a>
                            <?php else: ?>
                                <span class="badge bg-secondary">Facturado</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?eliminar=<?= $i ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Eliminar este registro?');">Eliminar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>