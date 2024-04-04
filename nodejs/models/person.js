module.exports = (sequelize, DataTypes) => {
  const Model = sequelize.define('person', {
    pid: {
      type: DataTypes.INTEGER,
      primaryKey: true,
    },
    name_real: {
      type: DataTypes.STRING(128),
    },
    name_family: {
      type: DataTypes.STRING(64),
    },
    workplace: {
      type: DataTypes.STRING(64),
    },
    date_birth: {
      type: DataTypes.DATE,
    },
    bid: {
      type: DataTypes.INTEGER,
    },
  }, {
    tableName: 'person',
    timestamps: false,
  })

  return Model
}