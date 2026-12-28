# Cambios

## 3.1.1 — 2026-12-28

- En el checkout se ve claramente qué banco está elegido: marca, borde y etiqueta «Elegida», también en temas que ocultan los botones de selección.

## 3.1.0 — 2026-12-28

Arreglos
- El pedido se guarda siempre con el banco que elige el cliente. Antes, en algunos temas iba siempre al primero.
- En PrestaShop 9 el pago ya no termina en error: el cliente ve la confirmación y recibe los datos.
- El cliente recibe un solo correo con los datos de la cuenta que ha elegido. Antes llegaban dos, y uno iba sin datos.
- El correo lleva también los datos correctos al reenviarlo desde la ficha del pedido.
- El periodo de reserva y la información para el cliente ya se muestran en el checkout.
- Las cuentas se pueden ordenar.
- «Impuestos incluidos» solo sale si el pedido lleva impuestos.
- Los datos que envía el cliente al pagar ya no se escriben en el registro del servidor.

Novedades
- Las cuentas se gestionan en la configuración del módulo. Desaparece la entrada «Bank Accounts» del menú.
- IBAN y BIC en campos propios, con comprobación del IBAN. La dirección del banco pasa a ser opcional.
- Botones para copiar el importe, el concepto y el IBAN en la confirmación del pedido.
- Cada pedido conserva los datos de la cuenta aunque después se edite o se borre, también si la compra se divide en varios pedidos.
- Textos del cliente en español, inglés, francés, portugués, alemán e italiano.
- Avisos de versión nueva y actualización desde la propia tienda.

Requiere PrestaShop 1.7.6 o superior.

## 3.0.0

- Varias cuentas bancarias a elegir por el cliente.
