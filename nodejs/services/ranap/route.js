const express = require('express')
const router = express.Router()
const controller = require('./controller')

const authMiddleware = require('../../middlewares/auth')

router.post('/update-dashboard', controller.updateDashboard)

module.exports = router
