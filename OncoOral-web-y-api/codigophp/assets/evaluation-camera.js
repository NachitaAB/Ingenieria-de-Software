(() => {
  'use strict';

  const form = document.getElementById('evaluation-form');
  const fileInput = document.getElementById('image_1');
  const cameraButton = document.getElementById('open-camera');
  const panel = document.getElementById('camera-panel');
  const video = document.getElementById('camera-video');
  const canvas = document.getElementById('camera-canvas');
  const captureButton = document.getElementById('capture-photo');
  const switchCameraButton = document.getElementById('switch-camera');
  const closeButton = document.getElementById('close-camera');
  const selectedLabel = document.getElementById('selected-image');
  const message = document.getElementById('camera-message');

  if (!form || !fileInput || !cameraButton || !panel || !video || !canvas) return;

  const MAX_BYTES = 5 * 1024 * 1024;
  const MAX_EDGE = 4096;
  const MAX_PIXELS = 10_000_000;
  const MIN_EDGE = 480;
  const MIN_LONG_EDGE = 640;
  let stream = null;
  let facingMode = 'environment';
  let checkingFile = false;
  let allowCheckedSubmit = false;
  let previewUrl = null;

  function say(text) {
    message.textContent = text;
  }

  function stopCamera() {
    if (stream) {
      stream.getTracks().forEach((track) => track.stop());
      stream = null;
    }
    video.srcObject = null;
    panel.hidden = true;
  }

  function cameraConstraints(mode, exact = false) {
    return {
      audio: false,
      video: {
        facingMode: exact ? { exact: mode } : { ideal: mode },
        width: { ideal: 1920 },
        height: { ideal: 1080 }
      }
    };
  }

  function imageSize(file) {
    if ('createImageBitmap' in window) {
      return createImageBitmap(file).then((bitmap) => {
        const dimensions = { width: bitmap.width, height: bitmap.height };
        bitmap.close();
        return dimensions;
      }).catch(() => imageSizeWithElement(file));
    }
    return imageSizeWithElement(file);
  }

  function imageSizeWithElement(file) {
    return new Promise((resolve, reject) => {
      const url = URL.createObjectURL(file);
      const img = new Image();
      img.onload = () => {
        const dimensions = { width: img.naturalWidth, height: img.naturalHeight };
        URL.revokeObjectURL(url);
        resolve(dimensions);
      };
      img.onerror = () => {
        URL.revokeObjectURL(url);
        reject(new Error('No se pudo leer la imagen. Prueba con un JPG o PNG.'));
      };
      img.src = url;
    });
  }

  async function validateFile(file, showResult = true) {
    if (!file) return false;
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
      if (showResult) say('Elige una imagen JPG o PNG.');
      return false;
    }
    if (file.size > MAX_BYTES) {
      if (showResult) say('La imagen pesa más de 5 MB. Elige una versión más pequeña.');
      return false;
    }

    try {
      const { width, height } = await imageSize(file);
      const longEdge = Math.max(width, height);
      const shortEdge = Math.min(width, height);
      if (shortEdge < MIN_EDGE || longEdge < MIN_LONG_EDGE) {
        if (showResult) say(`La imagen mide ${width} × ${height} px; necesita al menos 640 × 480 px, o equivalente vertical.`);
        return false;
      }
      if (longEdge > MAX_EDGE || width * height > MAX_PIXELS) {
        if (showResult) say(`La imagen mide ${width} × ${height} px y supera el máximo de 4096 px por lado o 10 megapíxeles. Usa una copia reducida.`);
        return false;
      }
      if (showResult) {
        selectedLabel.textContent = `${file.name} · ${width} × ${height} px · ${(file.size / 1024 / 1024).toFixed(2)} MB`;
        say('Imagen lista para enviar.');
      }
      return true;
    } catch (error) {
      if (showResult) say(error.message || 'No se pudo comprobar la imagen.');
      return false;
    }
  }

  fileInput.addEventListener('change', async () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    const file = fileInput.files && fileInput.files[0];
    if (!file) {
      selectedLabel.textContent = 'No hay imagen seleccionada.';
      return;
    }
    checkingFile = true;
    const ok = await validateFile(file);
    checkingFile = false;
    if (!ok) {
      fileInput.value = '';
      selectedLabel.textContent = 'No hay imagen seleccionada.';
    } else {
      previewUrl = URL.createObjectURL(file);
    }
  });

  cameraButton.addEventListener('click', async () => {
    say('Solicitando permiso para usar la cámara…');
    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      say('Este navegador no permite abrir la cámara aquí. Entra por HTTPS o usa “Seleccionar archivo”.');
      return;
    }

    try {
      facingMode = 'environment';
      stream = await navigator.mediaDevices.getUserMedia(cameraConstraints(facingMode));
      video.srcObject = stream;
      panel.hidden = false;
      switchCameraButton.textContent = 'Cambiar a cámara frontal';
      say('Cámara activa. Encuadra la zona y pulsa “Capturar foto”.');
      await video.play();
    } catch (error) {
      stopCamera();
      if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
        say('No se concedió el permiso de cámara. Puedes permitirlo en los ajustes del navegador o seleccionar un archivo.');
      } else {
        say('No se pudo abrir la cámara. Comprueba que el dispositivo tenga una cámara disponible o selecciona un archivo.');
      }
    }
  });

  switchCameraButton.addEventListener('click', async () => {
    if (!stream) return;
    const previousMode = facingMode;
    const nextMode = previousMode === 'environment' ? 'user' : 'environment';
    const previousDeviceId = stream.getVideoTracks()[0]?.getSettings().deviceId;
    switchCameraButton.disabled = true;
    captureButton.disabled = true;
    stream.getTracks().forEach((track) => track.stop());
    stream = null;
    video.srcObject = null;

    try {
      try {
        stream = await navigator.mediaDevices.getUserMedia(cameraConstraints(nextMode, true));
      } catch (exactError) {
        const cameras = (await navigator.mediaDevices.enumerateDevices())
          .filter((device) => device.kind === 'videoinput');
        const currentIndex = cameras.findIndex((device) => device.deviceId === previousDeviceId);
        const nextCamera = cameras.length > 1
          ? cameras[(currentIndex + 1 + cameras.length) % cameras.length]
          : null;
        if (!nextCamera) throw exactError;
        stream = await navigator.mediaDevices.getUserMedia({
          audio: false,
          video: {
            deviceId: { exact: nextCamera.deviceId },
            width: { ideal: 1920 },
            height: { ideal: 1080 }
          }
        });
      }
      facingMode = nextMode;
      video.srcObject = stream;
      await video.play();
      switchCameraButton.textContent = facingMode === 'environment'
        ? 'Cambiar a cámara frontal'
        : 'Cambiar a cámara trasera';
      say(facingMode === 'user' ? 'Cámara frontal activa.' : 'Cámara trasera activa.');
    } catch (error) {
      try {
        stream = await navigator.mediaDevices.getUserMedia(cameraConstraints(previousMode));
        video.srcObject = stream;
        await video.play();
        say('No se pudo cambiar de cámara. Se mantuvo la cámara anterior; este dispositivo puede tener solo una cámara disponible.');
      } catch (restoreError) {
        stopCamera();
        say('No se pudo cambiar ni recuperar la cámara. Vuelve a tocar “Tomar una foto” o selecciona un archivo.');
      }
    } finally {
      switchCameraButton.disabled = false;
      captureButton.disabled = false;
    }
  });

  function canvasBlob(targetCanvas, quality) {
    return new Promise((resolve) => targetCanvas.toBlob(resolve, 'image/jpeg', quality));
  }

  async function captureJpeg(width, height) {
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d', { alpha: false });
    context.drawImage(video, 0, 0, width, height);
    for (const quality of [0.9, 0.82, 0.74, 0.66, 0.58, 0.5]) {
      const blob = await canvasBlob(canvas, quality);
      if (blob && blob.size <= MAX_BYTES) return blob;
    }
    return null;
  }

  captureButton.addEventListener('click', async () => {
    const sourceWidth = video.videoWidth;
    const sourceHeight = video.videoHeight;
    if (!sourceWidth || !sourceHeight) {
      say('La cámara aún se está preparando. Espera un momento y vuelve a capturar.');
      return;
    }

    const scale = Math.min(
      1,
      MAX_EDGE / Math.max(sourceWidth, sourceHeight),
      Math.sqrt(MAX_PIXELS / (sourceWidth * sourceHeight))
    );
    let width = Math.floor(sourceWidth * scale);
    let height = Math.floor(sourceHeight * scale);
    if (Math.min(width, height) < MIN_EDGE || Math.max(width, height) < MIN_LONG_EDGE) {
      say(`La cámara entrega ${width} × ${height} px, menos que el mínimo requerido. Usa la otra cámara o selecciona un archivo.`);
      return;
    }

    captureButton.disabled = true;
    say('Preparando la foto con una resolución compatible…');
    try {
      let blob = await captureJpeg(width, height);
      while (!blob && Math.min(width, height) >= MIN_EDGE && Math.max(width, height) >= MIN_LONG_EDGE) {
        width = Math.floor(width * 0.9);
        height = Math.floor(height * 0.9);
        if (Math.min(width, height) < MIN_EDGE || Math.max(width, height) < MIN_LONG_EDGE) break;
        blob = await captureJpeg(width, height);
      }
      if (!blob) {
        say('No se pudo reducir la foto por debajo de 5 MB sin bajar del mínimo de resolución. Prueba con la galería o mejora la iluminación.');
        return;
      }
      const file = new File([blob], `foto-onco-oral-${Date.now()}.jpg`, { type: 'image/jpeg' });
      const transfer = new DataTransfer();
      transfer.items.add(file);
      fileInput.files = transfer.files;
      stopCamera();
      checkingFile = true;
      const ok = await validateFile(file);
      checkingFile = false;
      if (ok) {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
      } else {
        fileInput.value = '';
        selectedLabel.textContent = 'No hay imagen seleccionada.';
      }
    } catch (error) {
      say('El navegador no pudo preparar la foto. Usa “Seleccionar archivo” o vuelve a intentar.');
    } finally {
      captureButton.disabled = false;
    }
  });

  closeButton.addEventListener('click', () => {
    stopCamera();
    say('Cámara cerrada. Puedes seleccionar un archivo o volver a abrir la cámara.');
  });

  form.addEventListener('submit', async (event) => {
    if (allowCheckedSubmit) return;
    event.preventDefault();
    if (checkingFile) {
      say('Espera a que termine la comprobación de la imagen.');
      return;
    }
    const file = fileInput.files && fileInput.files[0];
    if (!file) {
      say('Primero toma una foto o selecciona un archivo.');
      return;
    }
    if (await validateFile(file)) {
      allowCheckedSubmit = true;
      stopCamera();
      form.requestSubmit(event.submitter || undefined);
    }
  });

  window.addEventListener('pagehide', () => {
    stopCamera();
    if (previewUrl) URL.revokeObjectURL(previewUrl);
  });
})();
