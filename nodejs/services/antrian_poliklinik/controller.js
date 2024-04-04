const { QueryTypes } = require('sequelize')
const transformer = require('../../helpers/transformer')

async function callPatient(req, res) {
  try {
    const payload = req.body
    const output = [payload.nomor, payload.regpid, payload.poli, payload.dsid, payload.is_spesialis]
    const plid = payload.plid
    req.io.emit(`antrian_poliklinik.call-patient.${plid}`,output)
  
    return transformer.success(res, {
      message: 'Success.',
       data: {
        regpid: payload.regpid,
        plid: plid,
      },
    })
  } catch (err) {
    console.log(err.message);
    return transformer.failed(res, {
      message: "Failed.",
    })
  }
}

async function countPatient(req, res) {
   try {
    const payload = req.body
    const plid = payload.plid
    const dsid = payload.dsid

    const data = await req.db.query(`
                                      SELECT * 
                                      FROM 
                                      ( SELECT SUM(jml) as total FROM (
                                        SELECT COUNT(*) AS jml FROM regpatient a WHERE a.dsid = :dsid AND DATE(a.reg_date) =DATE(NOW())
                                        UNION ALL
                                        SELECT COUNT(*) AS jml FROM perjanjian per WHERE DATE(tgl_janji) = DATE(NOW()) AND per.dsid = :dsid
                                        ) a
                                      ) x,
                                      (SELECT SUM(jml) as sisa FROM (
                                        SELECT COUNT(*) AS jml FROM regpatient a WHERE a.dsid = :dsid AND DATE(a.reg_date) =DATE(NOW()) and a.patient_status IS NULL
                                        UNION ALL
                                        SELECT COUNT(*) AS jml FROM perjanjian per WHERE DATE(tgl_janji) = DATE(NOW()) AND per.dsid = :dsid
                                      ) b
                                      ) xx
                                  `,{
                                      type: QueryTypes.SELECT,
                                      replacements: {
                                        dsid,
                                      },
                                    }
                                  )
    if (!data.length) {
      return transformer.failed(res, {
        message: 'Patient not found.',
        code: 404
      })
    }

    const output = [data[0], payload.dsid]

    req.io.emit(`antrian_poliklinik.count-patient.${plid}`,output)
  
    return transformer.success(res, {
      message: 'Success.',
    })
  } catch (err) {
    console.log(err.message);
    return transformer.failed(res, {
      message: "Failed.",
    })
  }
}

async function callPatientResponse(req, res) {
  try {
    const { regpid, plid } = req.body

    req.io.emit(`antrian_poliklinik.${plid}.call-patient.response.${regpid}`, {
      ok: true,
    })

    return transformer.success(res, {
      message: 'Success to response call patient.',
    })
  } catch (error) {
    return transformer.failed(res, {
      message: 'Failed to send response',
      data: error.stack,
    })
  }
}

module.exports = {
  callPatient,
  countPatient,
  callPatientResponse,
}