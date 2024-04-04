const { QueryTypes } = require('sequelize')
const transformer = require('../../helpers/transformer')

async function pasienBaru(req, res) {
  try {
    
    const payload = req.body
    const regpid = payload.regpid
    const data = await req.db.query(
      `SELECT
        r.pid, r.regpid, r.doctor_id, r.dsid, department.did, 
        name_formal AS department, format_rm(r.pid) AS no_rm, get_name(r.pid) nama_pasien, 
        no_urut, no_reg, reg_date
      FROM regpatient r
      INNER JOIN doctor_schedule ds ON ds.dsid = r.dsid
      INNER JOIN department ON department.did = ds.did
      WHERE r.regpid = :regpid`, {
        type: QueryTypes.SELECT,
        replacements: {
          regpid,
        }
      }
    )

    if (!data.length) {
      return transformer.failed(res, {
        message: 'Patient not found.',
        code: 404
      })
    }

    const output = data[0]
    req.io.emit(`worklist.new-patient.${output.doctor_id}`, output)
    req.io.emit(`worklist.new-patient-nurse`, output)
  
    return transformer.success(res, {
      message: 'Success to emit new patient.',
    })
  } catch (error) {
    return transformer.failed(res, {
      message: 'Failed to emit new patient.',
    })
  }
}

async function batalRegis(req, res) {
  try {
    const payload = req.body
    const regpid = payload.regpid
    const doctor_id = payload.doctor_id
    const dsid = payload.dsid
    req.io.emit(`worklist.cancel-patient.${doctor_id}`, payload)
    req.io.emit(`worklist.cancel-patient-nurse`, payload)
  
    return transformer.success(res, {
      message: 'Success to refresh doctor.',
    })
  } catch (err) {
    return transformer.failed(res, {
      message: "Failed to refresh doctor.",
    })
  }
}

async function refreshDoctor(req, res) {
  try {
    const payload = req.body
    console.log(payload)
    const regpid = payload.regpid
    const doctor_id = payload.doctor_id
    const dsid = payload.dsid
    const bfr_doctor_id = payload.bfr_doctor_id
    const bfr_dsid = payload.bfr_dsid
    req.io.emit(`worklist.cancel-patient.${bfr_doctor_id}`, payload)
    req.io.emit(`worklist.cancel-patient-nurse2`, payload)


    const data = await req.db.query(
      `SELECT
        r.pid, r.regpid, r.doctor_id, r.dsid, department.did, 
        name_formal AS department, format_rm(r.pid) AS no_rm, get_name(r.pid) nama_pasien, 
        no_urut, no_reg, reg_date
      FROM regpatient r
      INNER JOIN doctor_schedule ds ON ds.dsid = r.dsid
      INNER JOIN department ON department.did = ds.did
      WHERE r.regpid = :regpid`, {
        type: QueryTypes.SELECT,
        replacements: {
          regpid,
        }
      }
    )

    if (!data.length) {
      return transformer.failed(res, {
        message: 'Patient not found.',
        code: 404
      })
    }

    const output = data[0]
    req.io.emit(`worklist.new-patient.${output.doctor_id}`, output)
    req.io.emit(`worklist.new-patient-nurse`, output)

  
    return transformer.success(res, {
      message: 'Success to refresh doctor.',
    })
  } catch (err) {
    return transformer.failed(res, {
      message: "Failed to refresh doctor.",
    })
  }
}

module.exports = {
  pasienBaru,
  batalRegis,
  refreshDoctor,
}