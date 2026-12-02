# Run with `bin/rails runner`. Reads {username, email, password} as one JSON line on stdin and makes that email
# DocuSeal's admin. The first time, it does what SetupController#create does: account, user, app URL, signing certificate.
require 'json'

def answer(result)
  $stdout.puts(result.to_json)
  exit 0
end

begin
  request = JSON.parse($stdin.gets.to_s)
rescue JSON::ParserError
  answer(error: 'failed')
end
answer(error: 'failed') unless request.is_a?(Hash)

email = request['username'].to_s.strip.downcase
password = request['password'].to_s
answer(error: 'username-rejected') unless email.match?(URI::MailTo::EMAIL_REGEXP)
answer(error: 'password-rejected') if password.length < 6

begin
  ActiveRecord::Base.connection.verify!
  answer(error: 'not-ready') unless User.table_exists?
rescue StandardError
  answer(error: 'not-ready')
end

begin
  if User.exists?
    user = User.find_by(email: email) || (User.admins.count == 1 ? User.admins.first : nil)
    user ||= User.new(account: Account.order(:id).first, email: email, first_name: email.split('@').first.capitalize, role: User::ADMIN_ROLE)
    created = user.new_record?
    user.assign_attributes(email: email, password: password, role: User::ADMIN_ROLE)
    user.save ? answer(result: created ? 'created' : 'updated') : answer(error: user.errors.key?(:password) ? 'password-rejected' : 'failed')
  end

  account = Account.new(name: 'My organization', timezone: 'UTC', locale: 'en-US')
  user = account.users.new(email: email, password: password, first_name: email.split('@').first.capitalize, last_name: '')
  answer(error: user.errors.key?(:password) ? 'password-rejected' : 'failed') unless user.save

  account.encrypted_configs.create!([
    { key: EncryptedConfig::APP_URL_KEY, value: ENV.fetch('MOS_PUBLIC_URL') },
    { key: EncryptedConfig::ESIGN_CERTS_KEY, value: GenerateCertificate.call.transform_values(&:to_pem) }
  ])
  account.account_configs.create!(key: :fulltext_search, value: true) if SearchEntry.table_exists?
  answer(result: 'created')
rescue StandardError => e
  warn("mos-account: #{e.class}")
  answer(error: 'failed')
end
