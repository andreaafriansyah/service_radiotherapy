const express = require('express');
const router = express.Router();
const controller = require('./controller');

router.post('/report-process', controller.list);
router.post('/clear-history', controller.clearHistory);
router.post('/download-file', controller.downloadFile);

module.exports = router;