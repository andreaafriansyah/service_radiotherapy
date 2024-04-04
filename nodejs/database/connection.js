const {Sequelize, DataTypes} = require('sequelize')

function setConnection(configs) {
  return new Sequelize(configs.DB_NAME, configs.DB_USERNAME, configs.DB_PASSWORD, {
    host: configs.DB_HOST,
    port: configs.DB_PORT,
    dialect: 'postgres',
  })
}

// const models = {
//   Regpatient: require('../models/regpatient')(sequelize, DataTypes),
//   DoctorSchedule: require('../models/doctorSchedule')(sequelize, DataTypes),
//   Person: require('../models/person')(sequelize, DataTypes),
// }

// // Regpatient relations.
// models.Regpatient.belongsTo(models.DoctorSchedule, {
//   foreignKey: 'dsid',
// })
// models.Regpatient.belongsTo(models.Person, {
//   foreignKey: 'pid',
// })

// // Doctor Schedule.
// models.DoctorSchedule.hasOne(models.Regpatient, {
//   foreignKey: 'dsid',
// })
// models.DoctorSchedule.belongsTo(models.Person, {
//   foreignKey: 'pid',
// })

module.exports = {
  // models,
  setConnection,
}
