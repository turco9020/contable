<?php
// Iniciamos la sesión para auditar usuarios y verificar roles jerárquicos
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once $_SERVER['DOCUMENT_ROOT'] . '/contable/config/database.php';

$accion = $_GET['accion'] ?? '';

// Captura segura de datos de sesión
$usuario = $_SESSION['id'] ?? 0;
$rol = $_SESSION['rol'] ?? 'user';

switch ($accion) {
    
    case 'listar':
        header('Content-Type: application/json');
        $pestana = $_GET['pestana'] ?? 'RECIBIDOS';
        $data = [];

        // --- 1. FILTRADO DE LA TABLA PRINCIPAL ---
        // Definición de las condiciones base por estado
        if ($pestana === 'RECIBIDOS') {
            $condicionEstado = "ch.estado = 'RECIBIDO'";
        } elseif ($pestana === 'EMITIDOS') {
            $condicionEstado = "ch.estado = 'EMITIDO'";
        } elseif ($pestana === 'ENDOSADO') {
            $condicionEstado = "ch.estado = 'ENDOSADO'";
        } else {
            $condicionEstado = "ch.estado IN ('COBRADO', 'PAGADO')";
        }

        // Filtros de pantalla: valen para la tabla y para los contadores de las pestañas
        $filtros = '';
        $esFecha = fn($f) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) === 1;
        $f_desde = $_GET['f_desde'] ?? '';
        $f_hasta = $_GET['f_hasta'] ?? '';
        $f_caja  = $_GET['f_caja'] ?? '';
        $f_tipo  = $_GET['f_tipo'] ?? '';

        if ($esFecha($f_desde)) $filtros .= " AND ch.fecha_pago >= '$f_desde'";
        if ($esFecha($f_hasta)) $filtros .= " AND ch.fecha_pago <= '$f_hasta'";
        if ($f_caja === 'SIN_CAJA') {
            // Sin caja asignada, o con una caja que ya se eliminó (en la tabla se ven con "-")
            $filtros .= " AND (ch.caja_id IS NULL OR ch.caja_id NOT IN (SELECT id FROM cajas))";
        } elseif ($f_caja !== '') {
            $filtros .= " AND ch.caja_id = " . (int)$f_caja;
        }
        if (in_array($f_tipo, ['TERCERO', 'PROPIO', 'ECHEQ_TERCERO', 'ECHEQ_PROPIO'], true)) $filtros .= " AND ch.tipo = '$f_tipo'";

        // Cambiamos el SELECT * e incluimos el JOIN dinámico para auditar el usuario
        $sql = "SELECT ch.*, u.usuario AS usuario_nombre, cj.nombre AS caja_nombre 
                FROM cheques ch
                LEFT JOIN cajas cj ON cj.id = ch.caja_id
                LEFT JOIN usuarios u ON u.id = ch.usuario_id 
                WHERE $condicionEstado$filtros";

        // Si NO es Admin ni Contador, limitamos la visualización a sus propios registros
        if (strcasecmp($rol, 'admin') !== 0 && strcasecmp($rol, 'contador') !== 0) {
            $sql .= " AND ch.usuario_id = $usuario";
        }

        $res = $conn->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $data[] = $row;
            }
        }

        // --- 2. FILTRADO DE CONTADORES SUPERIORES ---
        $contadores = [
            'recibidos'   => 0,
            'emitidos'    => 0,
            'cedidos'     => 0,
            'finalizados' => 0
        ];

        $sqlCounts = "SELECT ch.estado, COUNT(*) as cant FROM cheques ch WHERE 1=1$filtros";
        
        // Aplicamos la misma restricción a los contadores globales de las pestañas
        if (strcasecmp($rol, 'admin') !== 0 && strcasecmp($rol, 'contador') !== 0) {
            $sqlCounts .= " AND ch.usuario_id = $usuario";
        }
        
        $sqlCounts .= " GROUP BY ch.estado";

        $resCounts = $conn->query($sqlCounts);
        if ($resCounts) {
            while ($c = $resCounts->fetch_assoc()) {
                if ($c['estado'] === 'RECIBIDO')  $contadores['recibidos']   += $c['cant'];
                if ($c['estado'] === 'EMITIDO')   $contadores['emitidos']    += $c['cant'];
                if ($c['estado'] === 'ENDOSADO')  $contadores['cedidos']     += $c['cant'];
                if (in_array($c['estado'], ['COBRADO', 'PAGADO'])) {
                    $contadores['finalizados'] += $c['cant'];
                }
            }
        }

        echo json_encode([
            'data' => $data,
            'contadores' => $contadores
        ]);
        break;

    case 'guardar':
        header('Content-Type: application/json');
        
        $id            = $_POST['id'] ?? '';
        $tipo          = $_POST['tipo'] ?? '';
        $estado        = $_POST['estado'] ?? '';
        $nro_cheque    = $_POST['nro_cheque'] ?? '';
        $fecha_emision = $_POST['fecha_emision'] ?? '';
        $fecha_pago    = $_POST['fecha_pago'] ?? '';
        $importe       = $_POST['importe'] ?? 0.00;
        $beneficiario  = $_POST['beneficiario'] ?? '';
        $observaciones = $_POST['observaciones'] ?? '';
        // Caja con la que se va a cubrir el cheque: solo informativa, no genera movimientos ni toca saldos
        $caja_id       = !empty($_POST['caja_id']) ? (int)$_POST['caja_id'] : null;

        if ($estado === 'RECIBIDO') {
            // Cheque recibido: el beneficiario es la propia empresa (Configuración → Empresa)
            require_once $_SERVER['DOCUMENT_ROOT'].'/contable/includes/empresa.php';
            $beneficiario = empresaDatos($conn)['razon_social'];
        }

        // Lógica para el archivo adjunto
        $nombre_archivo = null;
        
        if (!empty($id)) {
            $qActual = $conn->query("SELECT archivo FROM cheques WHERE id = $id");
            if ($qActual && $rAct = $qActual->fetch_assoc()) {
                $nombre_archivo = $rAct['archivo'];
            }
        }

        if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
            $dir_subida = $_SERVER['DOCUMENT_ROOT'] . '/contable/uploads/cheques/';
            
            if (!file_exists($dir_subida)) {
                mkdir($dir_subida, 0777, true);
            }

            $ext = pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION);
            $nombre_archivo = 'chk_' . time() . '_' . uniqid() . '.' . $ext;
            $ruta_completa = $dir_subida . $nombre_archivo;

            move_uploaded_file($_FILES['archivo']['tmp_name'], $ruta_completa);
        }

        if (empty($id)) {
            // INSERTAR NUEVO
            $stmt = $conn->prepare("INSERT INTO cheques (tipo, estado, nro_cheque, fecha_emision, fecha_pago, importe, beneficiario, caja_id, observaciones, archivo, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssdsissi", $tipo, $estado, $nro_cheque, $fecha_emision, $fecha_pago, $importe, $beneficiario, $caja_id, $observaciones, $nombre_archivo, $usuario);
        } else {
            // ACTUALIZAR EXISTENTE (Agregamos restricción por usuario_id si no es admin/contador)
            $extra_where = "";
            if (strcasecmp($rol, 'admin') !== 0 && strcasecmp($rol, 'contador') !== 0) {
                $extra_where = " AND usuario_id = ?";
            }
            
            $sql_update = "UPDATE cheques SET tipo = ?, estado = ?, nro_cheque = ?, fecha_emision = ?, fecha_pago = ?, importe = ?, beneficiario = ?, caja_id = ?, observaciones = ?, archivo = ? WHERE id = ?" . $extra_where;
            
            $stmt = $conn->prepare($sql_update);
            
            if (strcasecmp($rol, 'admin') !== 0 && strcasecmp($rol, 'contador') !== 0) {
                $stmt->bind_param("sssssdsissii", $tipo, $estado, $nro_cheque, $fecha_emision, $fecha_pago, $importe, $beneficiario, $caja_id, $observaciones, $nombre_archivo, $id, $usuario);
            } else {
                $stmt->bind_param("sssssdsissi", $tipo, $estado, $nro_cheque, $fecha_emision, $fecha_pago, $importe, $beneficiario, $caja_id, $observaciones, $nombre_archivo, $id);
            }
        }

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        $stmt->close();
        break;

    case 'eliminar':
        header('Content-Type: application/json');
        $id = $_POST['id'] ?? '';
        
        if (!empty($id)) {
            $qActual = $conn->query("SELECT archivo FROM cheques WHERE id = $id");
            if ($qActual && $rAct = $qActual->fetch_assoc()) {
                if ($rAct['archivo']) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . '/contable/uploads/cheques/' . $rAct['archivo']);
                }
            }

            $stmt = $conn->prepare("DELETE FROM cheques WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'error' => 'ID inválido']);
        }
        break;

    default:
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Acción no permitida']);
        break;
}