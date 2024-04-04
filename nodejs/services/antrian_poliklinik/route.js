const express = require('express')
const router = express.Router()
const controller = require('./controller')

const authMiddleware = require('../../middlewares/auth')

// router.use(authMiddleware)

router.post('/call-patient', controller.callPatient)
router.post('/count-patient', controller.countPatient)
router.post('/call-patient-response', controller.callPatientResponse)

module.exports = router