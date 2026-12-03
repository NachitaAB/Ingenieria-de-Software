<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Analizar una imagen</title>
</head>
<body>
  <h1>Analizar una imagen</h1>

  <form id="formulario">
    <label for="imagen">Selecciona una imagen</label>
    <input id="imagen" type="file" accept="image/*" required>
    <button type="submit">Enviar para análisis</button>
  </form>

  <p id="estado" role="status"></p>
  <pre id="resultado"></pre>

  <script>
    const formulario = document.getElementById("formulario");
    const estado = document.getElementById("estado");
    const resultado = document.getElementById("resultado");

    formulario.addEventListener("submit", async (evento) => {
      evento.preventDefault();

      const archivo = document.getElementById("imagen").files[0];
      if (!archivo) return;

      const datos = new FormData();
      datos.append("foto", archivo);

      estado.textContent = "Enviando imagen para análisis…";
      resultado.textContent = "";

      try {
        const respuesta = await fetch(
          "https://spectacle-padding-come.ngrok-free.dev/analizar",
          {
            method: "POST",
            headers: {
              "ngrok-skip-browser-warning": "true"
            },
            body: datos
          }
        );

        const texto = await respuesta.text();

        if (!respuesta.ok) {
          throw new Error(`Error HTTP ${respuesta.status}: ${texto}`);
        }

        const datosIA = JSON.parse(texto);

        if (datosIA.estado !== "exito") {
          throw new Error(datosIA.mensaje || "El análisis no terminó correctamente.");
        }

        estado.textContent = "Análisis recibido.";
        resultado.textContent =
          `Resultado: ${datosIA.diagnostico_cnn}\n` +
          `Confianza: ${datosIA.confianza}%\n` +
          `Tiempo: ${datosIA.tiempo_respuesta_segundos} segundos\n\n` +
          `${datosIA.informe_paciente}`;
      } catch (error) {
        estado.textContent = "No se pudo completar el análisis.";
        resultado.textContent = error.message;
      }
    });
  </script>
</body>
</html>