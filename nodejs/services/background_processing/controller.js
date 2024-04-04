const transformer = require('../../helpers/transformer')

async function list(req, res) {
  try {
    const payload = req.body

    req.io.emit(`background_processing.report.process`, payload)

    return transformer.success(res, {
      message: 'Success.'
    })
  } catch (err) {
    console.error(err.message);
    return transformer.failed(res, {
      message: "Failed.",
    })
  }
}

async function clearHistory(req, res) {
  try {
    req.io.emit('background_processing.clear_history');

    return transformer.success(res, {
      message: 'Success.',
    });
  } catch (err) {
    console.error(err.message);
    return transformer.failed(res, {
      message: "Failed.",
    });
  }
}

async function downloadFile(req, res) {
  try {
    bgpid = req.body.bgpid;

    req.io.emit('background_processing.download_file', bgpid);

    return transformer.success(res, {
      message: 'Success.',
    });
  } catch (error) {
    console.error(err.message);
    return transformer.failed(res, {
      message: 'Failed.',
    });
  }
}

module.exports = {
  list,
  clearHistory,
  downloadFile,
}