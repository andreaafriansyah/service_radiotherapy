const skeleton = {
  ok: 200,
  message: "",
  data: ""
}

function success(res, {message, data, code}) {
  const response = skeleton
  
  response.ok = true
  response.message = message
  response.data = data || null

  return res.status(code || 200).json(response)
}

function failed(res, {message, data, code}) {
  const response = skeleton
  
  response.ok = false
  response.message = message
  response.data = data || null

  return res.status(code || 500).json(response)
}

module.exports = {
  success,
  failed
}