# Ulfito — rostro oficial de Fenrir Baby Shower

Referencias proporcionadas por el usuario. Mantener los originales y los rasgos del lobito bebé: pelaje gris/blanco, ojos cálidos, ropa y emblema de Fenrir.

- 18a7294f-53d5-4504-bf6f-988287b97d44.png: bienvenida y marca compartida.
- 8df38636-de2b-4132-86fa-1452986a75aa.png: abrazo al peluche, bienvenida del registro.
- 56b81336-cc4e-44fa-830d-0f7e58c4ecf5.png: jugando con aros, panel sin eventos.
- Las otras tres referencias se conservan para futuras composiciones.

Para regenerar los recursos ligeros: `docker compose --env-file environments/dev.env exec -T app php scripts/prepare-ulfito.php`.

Los JPEG de 240, 480 y 768 px en public/images/ulfito se versionan para que no sea necesario regenerarlos al desplegar. Ulfito.vue selecciona el tamaño apropiado con srcset/sizes. No servir los originales pesados desde las pantallas.
