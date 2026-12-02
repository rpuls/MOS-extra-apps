// MOS account command: reads {username, email, password} as one JSON line on stdin and creates or updates that
// email sign-in user, the way bin/manage_users does; that tool reads the password from an argument or a terminal.
const logger = require('/hedgedoc/lib/logger')
logger.transports.forEach((transport) => { transport.level = 'warning' })

const models = require('/hedgedoc/lib/models/')
const { ValidationError } = require('/hedgedoc/node_modules/sequelize')

function answer (result) {
  process.stdout.write(`${JSON.stringify(result)}\n`, () => process.exit(0))
}

async function setAccount (email, password) {
  await models.sequelize.authenticate()
  const user = await models.User.findOne({ where: { email, profileProvider: 'email' } })
  if (user) {
    user.password = password
    await user.save()
    return 'updated'
  }
  await models.User.create({ email, password, profileProvider: 'email' })
  return 'created'
}

let input = ''
process.stdin.setEncoding('utf8')
process.stdin.on('data', (chunk) => { input += chunk })
process.stdin.on('end', () => {
  let request
  try {
    request = JSON.parse(input.split('\n')[0])
  } catch {
    return answer({ error: 'failed' })
  }
  const { username, password } = request || {}
  if (typeof username !== 'string' || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(username)) return answer({ error: 'username-rejected' })
  if (typeof password !== 'string' || password.length === 0) return answer({ error: 'password-rejected' })

  setAccount(username, password)
    .then((result) => answer({ result }))
    .catch((err) => answer({ error: err instanceof ValidationError ? 'username-rejected' : 'not-ready' }))
})
