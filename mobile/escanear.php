<?php
/**
 * Página de escaneo de QR para la app móvil
 * Sistema de Gestión de Créditos y Cobros
 */

// Iniciar sesión
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cobrador') {
    header('Location: ../login.php');
    exit;
}

// Obtener cobrador actual
$cobrador_id = $_SESSION['usuario_id'];
$cobrador_nombre = $_SESSION['usuario_nombre'];

// Título de la página
$titulo_pagina = "Escanear QR";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0d6efd">
    <title><?php echo $titulo_pagina; ?> - Sistema de Cobros</title>
    
    <!-- CSS Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CSS Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS personalizado -->
    <link rel="stylesheet" href="../assets/css/mobile-style.css">
    
    <!-- PWA manifest -->
    <link rel="manifest" href="manifest.json">
    
    <style>
        #qr-scanner {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            height: 70vh;
            position: relative;
            overflow: hidden;
            background-color: #000;
            border-radius: 10px;
        }
        
        #qr-scanner video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .scanner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10;
        }
        
        .scanner-target {
            width: 70%;
            height: 70%;
            border: 2px solid #fff;
            border-radius: 10px;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.5);
        }
        
        .target-corner {
            position: absolute;
            width: 20px;
            height: 20px;
            border-color: #0d6efd;
            border-style: solid;
            border-width: 0;
        }
        
        .top-left {
            top: 15%;
            left: 15%;
            border-top-width: 4px;
            border-left-width: 4px;
            border-top-left-radius: 5px;
        }
        
        .top-right {
            top: 15%;
            right: 15%;
            border-top-width: 4px;
            border-right-width: 4px;
            border-top-right-radius: 5px;
        }
        
        .bottom-left {
            bottom: 15%;
            left: 15%;
            border-bottom-width: 4px;
            border-left-width: 4px;
            border-bottom-left-radius: 5px;
        }
        
        .bottom-right {
            bottom: 15%;
            right: 15%;
            border-bottom-width: 4px;
            border-right-width: 4px;
            border-bottom-right-radius: 5px;
        }
        
        .scanner-help {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            color: #fff;
            font-size: 14px;
            z-index: 20;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.8);
        }
        
        .scan-result {
            width: 100%;
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            border-radius: 10px;
            display: none;
        }
        
        .scan-details {
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
            background-color: #f8f9fa;
        }
        
        #toggleCameraBtn {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 20;
            color: #fff;
            background-color: rgba(0,0,0,0.5);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
    </style>
</head>
<body>
    <!-- Cabecera -->
    <header class="bg-primary text-white py-3">
        <div class="container">
            <h1 class="h4 mb-0">Escanear Código QR</h1>
        </div>
    </header>
    
    <!-- Contenido principal -->
    <div class="container my-4">
        <!-- Escáner QR -->
        <div id="qr-scanner">
            <video id="video" playsinline></video>
            <div class="scanner-overlay">
                <div class="scanner-target">
                    <div class="target-corner top-left"></div>
                    <div class="target-corner top-right"></div>
                    <div class="target-corner bottom-left"></div>
                    <div class="target-corner bottom-right"></div>
                </div>
            </div>
            <div class="scanner-help">Apunta la cámara al código QR del cliente</div>
            <button id="toggleCameraBtn" class="btn" title="Cambiar cámara">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
        
        <!-- Resultado del escaneo -->
        <div id="scan-result" class="scan-result">
            <div class="text-center mb-3">
                <i class="fas fa-check-circle text-success fa-3x"></i>
                <h2 class="h4 mt-2">¡Código Escaneado!</h2>
            </div>
            
            <div id="load-indicator" class="text-center d-none">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
                <p class="mt-2">Obteniendo datos del cliente...</p>
            </div>
            
            <div id="client-details" class="scan-details d-none">
                <h3 class="h5 mb-3">Datos del Cliente</h3>
                <p><strong>Nombre:</strong> <span id="client-name"></span></p>
                <p><strong>Dirección:</strong> <span id="client-address"></span></p>
                <p><strong>Teléfono:</strong> <span id="client-phone"></span></p>
                <hr>
                <h3 class="h5 mb-3">Detalles del Pago</h3>
                <p><strong>Monto:</strong> $<span id="payment-amount"></span></p>
                <p><strong>Cuota:</strong> <span id="payment-quota"></span></p>
                <p><strong>Estado:</strong> <span id="payment-status"></span></p>
            </div>
            
            <div id="error-message" class="alert alert-danger mt-3 d-none">
                Error al procesar el código QR.
            </div>
            
            <div class="d-grid gap-2 mt-4">
                <button id="process-payment" class="btn btn-success d-none">
                    <i class="fas fa-check-circle me-2"></i> Procesar Pago
                </button>
                <button id="scan-again" class="btn btn-primary">
                    <i class="fas fa-qrcode me-2"></i> Escanear Otro
                </button>
            </div>
        </div>
    </div>
    
    <!-- Barra de navegación inferior -->
    <nav class="navbar navbar-dark bg-primary fixed-bottom">
        <div class="container-fluid">
            <div class="navbar-nav flex-row justify-content-around w-100">
                <a class="nav-link text-center" href="cobros.php">
                    <i class="fas fa-money-bill-wave d-block"></i>
                    Cobros
                </a>
                <a class="nav-link active text-center" href="escanear.php">
                    <i class="fas fa-qrcode d-block"></i>
                    Escanear
                </a>
                <a class="nav-link text-center" href="reportes.php">
                    <i class="fas fa-chart-bar d-block"></i>
                    Reportes
                </a>
                <a class="nav-link text-center" href="perfil.php">
                    <i class="fas fa-user d-block"></i>
                    Perfil
                </a>
            </div>
        </div>
    </nav>
    
    <!-- Modal de cobro -->
    <div class="modal fade" id="modalCobro" tabindex="-1" aria-labelledby="modalCobroLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCobroLabel">Registrar Cobro</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formCobro" action="../api/cobros.php" method="POST">
                        <input type="hidden" id="qrContent" name="qr_content">
                        <input type="hidden" id="cobradorId" name="cobrador_id" value="<?php echo $cobrador_id; ?>">
                        <input type="hidden" id="latitud" name="latitud">
                        <input type="hidden" id="longitud" name="longitud">
                        
                        <div class="mb-3">
                            <label for="clienteNombre" class="form-label">Cliente</label>
                            <input type="text" class="form-control" id="clienteNombre" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="montoAPagar" class="form-label">Monto a Pagar</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="montoAPagar" name="monto" step="0.01" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="metodoPago" class="form-label">Método de Pago</label>
                            <select class="form-select" id="metodoPago" name="metodo_pago" required>
                                <option value="efectivo" selected>Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        
                        <div id="seccionTransferencia" class="mb-3 d-none">
                            <label for="codigoTransaccion" class="form-label">Código de Transacción</label>
                            <input type="text" class="form-control" id="codigoTransaccion" name="codigo_transaccion">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="btnRegistrarPago">
                        <i class="fas fa-check-circle me-1"></i> Registrar Pago
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Toast de notificación -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
        <div id="liveToast" class="toast hide" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <strong class="me-auto" id="toastTitle">Notificación</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar"></button>
            </div>
            <div class="toast-body" id="toastMessage">
                Mensaje de notificación aquí.
            </div>
        </div>
    </div>
    
    <!-- JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript JSQr para escaneo de QR -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
    
    <!-- JavaScript personalizado -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Elementos DOM
            const video = document.getElementById('video');
            const qrScanner = document.getElementById('qr-scanner');
            const scanResult = document.getElementById('scan-result');
            const clientDetails = document.getElementById('client-details');
            const loadIndicator = document.getElementById('load-indicator');
            const errorMessage = document.getElementById('error-message');
            const scanAgainBtn = document.getElementById('scan-again');
            const processPaymentBtn = document.getElementById('process-payment');
            const toggleCameraBtn = document.getElementById('toggleCameraBtn');
            const formCobro = document.getElementById('formCobro');
            const btnRegistrarPago = document.getElementById('btnRegistrarPago');
            const metodoPagoSelect = document.getElementById('metodoPago');
            const seccionTransferencia = document.getElementById('seccionTransferencia');
            
            // Variables para el escáner
            let canvasElement;
            let canvas;
            let scanning = false;
            let currentStream = null;
            let currentFacingMode = 'environment'; // 'user' para frontal, 'environment' para posterior
            
            // Iniciar escáner
            iniciarEscaner();
            
            // Función para iniciar el escáner
            function iniciarEscaner() {
                // Crear canvas para el procesamiento de la imagen
                canvasElement = document.createElement("canvas");
                canvas = canvasElement.getContext("2d");
                
                // Iniciar la cámara
                cambiarCamara(currentFacingMode);
                
                // Iniciar el escaneo
                scanning = true;
                requestAnimationFrame(tick);
            }
            
            // Función para cambiar la cámara
            function cambiarCamara(facingMode) {
                // Detener el stream actual si existe
                if (currentStream) {
                    currentStream.getTracks().forEach(track => {
                        track.stop();
                    });
                }
                
                // Configurar constraints para la cámara
                const constraints = {
                    audio: false,
                    video: {
                        facingMode: facingMode,
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    }
                };
                
                // Solicitar acceso a la cámara
                navigator.mediaDevices.getUserMedia(constraints)
                    .then(function(stream) {
                        currentStream = stream;
                        video.srcObject = stream;
                        video.setAttribute("playsinline", true); // Requerido para iOS
                        video.play();
                    })
                    .catch(function(err) {
                        console.error("Error al acceder a la cámara:", err);
                        mostrarNotificacion('Error', 'No se pudo acceder a la cámara. Verifica los permisos.', 'danger');
                    });
            }
            
            // Toggle para cambiar de cámara frontal a posterior
            toggleCameraBtn.addEventListener('click', function() {
                currentFacingMode = (currentFacingMode === 'environment') ? 'user' : 'environment';
                cambiarCamara(currentFacingMode);
            });
            
            // Función principal de escaneo (se ejecuta en cada frame de video)
            function tick() {
                if (video.readyState === video.HAVE_ENOUGH_DATA && scanning) {
                    // Establecer dimensiones del canvas
                    canvasElement.height = video.videoHeight;
                    canvasElement.width = video.videoWidth;
                    
                    // Dibujar el frame actual del video en el canvas
                    canvas.drawImage(video, 0, 0, canvasElement.width, canvasElement.height);
                    
                    // Obtener datos de imagen para procesamiento
                    const imageData = canvas.getImageData(0, 0, canvasElement.width, canvasElement.height);
                    
                    // Procesar la imagen con jsQR
                    const code = jsQR(imageData.data, imageData.width, imageData.height, {
                        inversionAttempts: "dontInvert",
                    });
                    
                    // Si se detecta un código QR
                    if (code) {
                        console.log("QR Code detected:", code.data);
                        
                        // Detener el escaneo
                        scanning = false;
                        
                        // Reproducir sonido de éxito
                        reproducirSonido();
                        
                        // Mostrar vibración si está disponible
                        if (navigator.vibrate) {
                            navigator.vibrate(200);
                        }
                        
                        // Procesar el código QR
                        procesarCodigoQR(code.data);
                        
                        return;
                    }
                }
                
                // Continuar escaneando
                if (scanning) {
                    requestAnimationFrame(tick);
                }
            }
            
            // Función para procesar el código QR escaneado
            function procesarCodigoQR(qrData) {
                // Ocultar scanner y mostrar resultado
                qrScanner.style.display = 'none';
                scanResult.style.display = 'block';
                
                // Mostrar indicador de carga
                loadIndicator.classList.remove('d-none');
                clientDetails.classList.add('d-none');
                errorMessage.classList.add('d-none');
                processPaymentBtn.classList.add('d-none');
                
                // Guardar contenido del QR para el formulario
                document.getElementById('qrContent').value = qrData;
                
                // Obtener ubicación actual
                obtenerUbicacion();
                
                // Consultar datos del cliente a través de la API
                fetch('../api/verificar_qr.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ qr_content: qrData })
                })
                .then(response => response.json())
                .then(data => {
                    loadIndicator.classList.add('d-none');
                    
                    if (data.exito) {
                        // Mostrar detalles del cliente
                        clientDetails.classList.remove('d-none');
                        processPaymentBtn.classList.remove('d-none');
                        
                        // Llenar datos del cliente
                        document.getElementById('client-name').textContent = data.cliente.nombre + ' ' + data.cliente.apellido;
                        document.getElementById('client-address').textContent = data.cliente.direccion;
                        document.getElementById('client-phone').textContent = data.cliente.telefono;
                        
                        // Llenar datos del pago
                        document.getElementById('payment-amount').textContent = data.pago.monto;
                        document.getElementById('payment-quota').textContent = `${data.pago.numero_cuota} de ${data.pago.total_cuotas}`;
                        
                        // Mostrar estado del pago con formatos según días de atraso
                        const diasAtraso = data.pago.dias_atraso;
                        let estadoHTML = '';
                        
                        if (diasAtraso <= 0) {
                            estadoHTML = '<span class="badge bg-success">Al día</span>';
                        } else if (diasAtraso <= 3) {
                            estadoHTML = `<span class="badge bg-warning text-dark">Atrasado (${diasAtraso} días)</span>`;
                        } else {
                            estadoHTML = `<span class="badge bg-danger">Crítico (${diasAtraso} días)</span>`;
                        }
                        
                        document.getElementById('payment-status').innerHTML = estadoHTML;
                        
                        // Preparar datos para el modal de cobro
                        document.getElementById('clienteNombre').value = data.cliente.nombre + ' ' + data.cliente.apellido;
                        document.getElementById('montoAPagar').value = data.pago.monto;
                    } else {
                        // Mostrar error
                        errorMessage.classList.remove('d-none');
                        errorMessage.textContent = data.mensaje;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    loadIndicator.classList.add('d-none');
                    errorMessage.classList.remove('d-none');
                    errorMessage.textContent = 'Error al comunicarse con el servidor';
                });
            }
            
            // Botón para procesar pago
            processPaymentBtn.addEventListener('click', function() {
                // Mostrar modal de cobro
                const modalCobro = new bootstrap.Modal(document.getElementById('modalCobro'));
                modalCobro.show();
            });
            
            // Botón para escanear de nuevo
            scanAgainBtn.addEventListener('click', function() {
                // Reiniciar el escáner
                qrScanner.style.display = 'block';
                scanResult.style.display = 'none';
                scanning = true;
                requestAnimationFrame(tick);
            });
            
            // Detectar cambio en método de pago
            metodoPagoSelect.addEventListener('change', function() {
                if (this.value === 'transferencia') {
                    seccionTransferencia.classList.remove('d-none');
                } else {
                    seccionTransferencia.classList.add('d-none');
                }
            });
            
            // Registrar pago
            btnRegistrarPago.addEventListener('click', function() {
                if (formCobro.checkValidity()) {
                    // Convertir formulario a JSON
                    const formData = new FormData(formCobro);
                    const jsonData = {};
                    formData.forEach((value, key) => {
                        jsonData[key] = value;
                    });
                    
                    // Enviar datos con Fetch API
                    fetch('../api/procesar_pago_qr.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(jsonData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.exito) {
                            // Cerrar modal
                            const modal = bootstrap.Modal.getInstance(document.getElementById('modalCobro'));
                            modal.hide();
                            
                            // Mostrar notificación
                            mostrarNotificacion('¡Pago registrado!', data.mensaje, 'success');
                            
                            // Ocultar botón de procesar pago
                            processPaymentBtn.classList.add('d-none');
                            
                            // Actualizar estado en la UI
                            document.getElementById('payment-status').innerHTML = '<span class="badge bg-success">Pagado</span>';
                            
                            // Si se generó comprobante, ofrecer descargarlo
                            if (data.comprobante_path) {
                                // Implementar descarga o visualización del comprobante
                            }
                        } else {
                            mostrarNotificacion('Error', data.mensaje, 'danger');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        mostrarNotificacion('Error', 'Ocurrió un error al procesar el pago', 'danger');
                    });
                } else {
                    formCobro.reportValidity();
                }
            });
            
            // Función para reproducir sonido de éxito
            function reproducirSonido() {
                const audio = new Audio('../assets/sounds/beep.mp3');
                audio.play();
            }
            
            // Función para obtener ubicación
            function obtenerUbicacion() {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            document.getElementById('latitud').value = position.coords.latitude;
                            document.getElementById('longitud').value = position.coords.longitude;
                        },
                        function(error) {
                            console.warn("Error de geolocalización:", error.message);
                        }
                    );
                }
            }
            
            // Función para mostrar notificación
            function mostrarNotificacion(titulo, mensaje, tipo) {
                const toast = document.getElementById('liveToast');
                const toastTitle = document.getElementById('toastTitle');
                const toastMessage = document.getElementById('toastMessage');
                
                // Actualizar contenido
                toastTitle.textContent = titulo;
                toastMessage.textContent = mensaje;
                
                // Actualizar clase de estilo según tipo
                toast.classList.remove('bg-success', 'bg-danger', 'bg-warning');
                
                if (tipo === 'success') {
                    toast.classList.add('bg-success', 'text-white');
                } else if (tipo === 'danger') {
                    toast.classList.add('bg-danger', 'text-white');
                } else if (tipo === 'warning') {
                    toast.classList.add('bg-warning', 'text-dark');
                }
                
                // Mostrar notificación
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
            }
        });
    </script>
</body>
</html>