module.exports = (sequelize, DataTypes) => {
  const Model = sequelize.define('doctor_schedule', {
    dsid: {
      type: DataTypes.INTEGER,
      primaryKey: true,
    },
    pid: {
      type: DataTypes.INTEGER,
    },
    did: {
      type: DataTypes.INTEGER,
    },
    weekday: {
      type: DataTypes.INTEGER,
    },
    start_hour: {
      type: DataTypes.INTEGER,
    },
    start_minute: {
      type: DataTypes.INTEGER,
    },
    end_hour: {
      type: DataTypes.INTEGER,
    },
    end_minute: {
      type: DataTypes.INTEGER,
    },
    status: {
      type: DataTypes.STRING(32),
    },
    history: {
      type: DataTypes.TEXT,
    },
    modify_id: {
      type: DataTypes.INTEGER,
    },
    modify_time: {
      type: DataTypes.DATE,
    },
    create_id: {
      type: DataTypes.INTEGER,
    },
    create_time: {
      type: DataTypes.DATE,
    },
    spare_time: {
      type: DataTypes.INTEGER,
    },
    maks_pasien_kunjungan: {
      type: DataTypes.INTEGER,
    },
    maks_pasien_perjanjian: {
      type: DataTypes.INTEGER,
    },
    is_delay: {
      type: DataTypes.BOOLEAN,
    },
    delay_period: {
      type: DataTypes.INTEGER,
    },
    delay_date: {
      type: DataTypes.DATE(0),
    },
    daily_room: {
      type: DataTypes.STRING(15),
    },
    daily_floor: {
      type: DataTypes.STRING(15),
    },
    is_slot: {
      type: DataTypes.BOOLEAN,
    },
    max_slot: {
      type: DataTypes.INTEGER,
    },
    bid: {
      type: DataTypes.INTEGER,
    },
  }, {
    tableName: 'doctor_schedule',
    timestamps: false,
  })

  return Model
}