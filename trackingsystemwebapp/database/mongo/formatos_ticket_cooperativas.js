// Inicializa el campo formatos_ticket (formatos del botón "Imprimir") de las cooperativas existentes.
//
//   Formato 1: ticket genérico            (por defecto)
//   Formato 2: ticket comparativo anterior / unidad / siguiente (antes "Albosau")
//   Formato 3: ticket simple con nombres de puntos de control   (antes "Orquídeas")
//
// Ejecutar ANTES o junto con el despliegue del código:
//   mongo <host>/<base_de_datos> formatos_ticket_cooperativas.js
//   (o mongosh <uri> --file formatos_ticket_cooperativas.js)

// Cooperativas que hoy imprimen con el Formato 2.
var formato2 = [
    ObjectId('588d3d677aea915d897ff041'),
    ObjectId('62d762dd2243df1cd73a79e2'),
    ObjectId('63e58b552243df4233755082')  // Perla Pacífico
];

// Cooperativas que hoy imprimen con el Formato 3.
var formato3 = [
    ObjectId('646253b12243df426b1e2a82')  // Orquídeas
];

var r2 = db.cooperativas.updateMany({ _id: { $in: formato2 } }, { $set: { formatos_ticket: [2] } });
var r3 = db.cooperativas.updateMany({ _id: { $in: formato3 } }, { $set: { formatos_ticket: [3] } });

// El resto de cooperativas que aún no tienen el campo: Formato 1.
var r1 = db.cooperativas.updateMany(
    { _id: { $nin: formato2.concat(formato3) }, formatos_ticket: { $exists: false } },
    { $set: { formatos_ticket: [1] } }
);

print('Formato 2: ' + r2.modifiedCount + ' cooperativas');
print('Formato 3: ' + r3.modifiedCount + ' cooperativas');
print('Formato 1: ' + r1.modifiedCount + ' cooperativas');

// Verificación
db.cooperativas.find({}, { descripcion: 1, formatos_ticket: 1 }).sort({ descripcion: 1 }).forEach(function (c) {
    print(c._id + '  ' + c.descripcion + '  ->  ' + JSON.stringify(c.formatos_ticket));
});
