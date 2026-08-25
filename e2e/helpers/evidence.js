const fs = require('fs');
const path = require('path');

function evidencePathFor(source) {
  const fileName =
    source === 'integration'
      ? 'api-contract-integration.json'
      : 'api-contract-frontend.json';
  return path.join(__dirname, '../../tests/test-results', fileName);
}

function isoNow() {
  const d = new Date();
  const pad = (n) => String(n).padStart(2, '0');
  const offset = -d.getTimezoneOffset();
  const sign = offset >= 0 ? '+' : '-';
  const oh = pad(Math.floor(Math.abs(offset) / 60));
  const om = pad(Math.abs(offset) % 60);
  return (
    `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}` +
    `T${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}` +
    `${sign}${oh}:${om}`
  );
}

function ensureEvidence(source, command) {
  const file = evidencePathFor(source);
  fs.mkdirSync(path.dirname(file), { recursive: true });
  if (!fs.existsSync(file)) {
    fs.writeFileSync(
      file,
      JSON.stringify(
        {
          version: 1,
          source,
          producer: {
            command,
            generated_at: isoNow(),
          },
          records: [],
        },
        null,
        2
      ),
      'utf8'
    );
  }
  const payload = JSON.parse(fs.readFileSync(file, 'utf8'));
  payload.source = source;
  payload.producer = {
    command,
    generated_at: isoNow(),
  };
  if (!Array.isArray(payload.records)) {
    payload.records = [];
  }
  fs.writeFileSync(file, JSON.stringify(payload, null, 2), 'utf8');
  return file;
}

function recordContract(source, command, record) {
  const file = ensureEvidence(source, command);
  const payload = JSON.parse(fs.readFileSync(file, 'utf8'));
  payload.records = payload.records.filter(
    (item) =>
      !(item.contract_id === record.contract_id && item.scenario_id === record.scenario_id)
  );
  payload.records.push({
    contract_id: record.contract_id,
    scenario_id: record.scenario_id,
    method: record.method,
    path: record.path,
    status: record.status,
    request: record.request === undefined ? null : record.request,
    response: record.response,
  });
  payload.producer = {
    command,
    generated_at: isoNow(),
  };
  fs.writeFileSync(file, JSON.stringify(payload, null, 2), 'utf8');
}

module.exports = {
  evidencePathFor,
  ensureEvidence,
  recordContract,
};
