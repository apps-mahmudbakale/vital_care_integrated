<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orthanc Webhook Debug</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Courier New', monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: #4ec9b0;
            margin-bottom: 10px;
            font-size: 24px;
        }
        .timestamp {
            color: #858585;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .section {
            background: #252526;
            border: 1px solid #3e3e42;
            border-radius: 4px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .section-header {
            background: #2d2d30;
            padding: 12px 20px;
            border-bottom: 1px solid #3e3e42;
            font-weight: bold;
            color: #4ec9b0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .section-content {
            padding: 20px;
        }
        .key-value {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 15px;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #3e3e42;
        }
        .key-value:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .key {
            color: #9cdcfe;
            font-weight: bold;
        }
        .value {
            color: #ce9178;
            word-break: break-all;
        }
        .json-block {
            background: #1e1e1e;
            padding: 15px;
            border-radius: 4px;
            overflow-x: auto;
            border: 1px solid #3e3e42;
        }
        pre {
            margin: 0;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success {
            background: #0e639c;
            color: #fff;
        }
        .badge-info {
            background: #1a7f37;
            color: #fff;
        }
        .badge-warning {
            background: #9a6700;
            color: #fff;
        }
        .empty {
            color: #858585;
            font-style: italic;
        }
        .highlight {
            background: #264f78;
            padding: 2px 4px;
            border-radius: 2px;
        }
        .success-message {
            background: #1a7f37;
            color: #fff;
            padding: 15px 20px;
            border-radius: 4px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .copy-btn {
            background: #0e639c;
            color: #fff;
            border: none;
            padding: 6px 12px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            font-family: inherit;
        }
        .copy-btn:hover {
            background: #1177bb;
        }
        .copy-btn:active {
            background: #0d5a8f;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Orthanc Webhook Debug</h1>
        <div class="timestamp">{{ $data['timestamp'] }}</div>

        <div class="success-message">
            <span style="font-size: 24px;">✓</span>
            <div>
                <strong>Webhook Received Successfully!</strong><br>
                <small>All data has been logged to storage/logs/orthanc-debug.log</small>
            </div>
        </div>

        <!-- Request Info -->
        <div class="section">
            <div class="section-header">
                <span>📡 Request Information</span>
                <span class="badge badge-success">{{ $data['method'] }}</span>
            </div>
            <div class="section-content">
                <div class="key-value">
                    <div class="key">Method:</div>
                    <div class="value">{{ $data['method'] }}</div>
                </div>
                <div class="key-value">
                    <div class="key">URL:</div>
                    <div class="value">{{ $data['url'] }}</div>
                </div>
                <div class="key-value">
                    <div class="key">IP Address:</div>
                    <div class="value">{{ $data['ip'] }}</div>
                </div>
                <div class="key-value">
                    <div class="key">User Agent:</div>
                    <div class="value">{{ $data['user_agent'] ?? 'N/A' }}</div>
                </div>
                <div class="key-value">
                    <div class="key">Content Type:</div>
                    <div class="value">{{ $data['content_type'] ?? 'N/A' }}</div>
                </div>
            </div>
        </div>

        <!-- POST Data (Parsed) -->
        @if(!empty($data['post_data']))
        <div class="section">
            <div class="section-header">
                <span>📦 POST Data (Parsed)</span>
                <button class="copy-btn" onclick="copyToClipboard('post-data')">Copy JSON</button>
            </div>
            <div class="section-content">
                @foreach($data['post_data'] as $key => $value)
                <div class="key-value">
                    <div class="key">{{ $key }}:</div>
                    <div class="value">
                        @if(is_array($value))
                            <span class="highlight">{{ json_encode($value) }}</span>
                        @else
                            <span class="highlight">{{ $value }}</span>
                        @endif
                    </div>
                </div>
                @endforeach
                <div class="json-block" id="post-data">
                    <pre>{{ json_encode($data['post_data'], JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
        </div>
        @endif

        <!-- JSON Decoded -->
        @if(!empty($data['json_decoded']))
        <div class="section">
            <div class="section-header">
                <span>🔄 JSON Decoded Body</span>
                <button class="copy-btn" onclick="copyToClipboard('json-decoded')">Copy JSON</button>
            </div>
            <div class="section-content">
                <div class="json-block" id="json-decoded">
                    <pre>{{ json_encode($data['json_decoded'], JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
        </div>
        @endif

        <!-- Raw Body -->
        @if(!empty($data['raw_body']))
        <div class="section">
            <div class="section-header">
                <span>📄 Raw Request Body</span>
                <button class="copy-btn" onclick="copyToClipboard('raw-body')">Copy</button>
            </div>
            <div class="section-content">
                <div class="json-block" id="raw-body">
                    <pre>{{ $data['raw_body'] }}</pre>
                </div>
            </div>
        </div>
        @endif

        <!-- Headers -->
        <div class="section">
            <div class="section-header">
                <span>📋 Request Headers</span>
                <button class="copy-btn" onclick="copyToClipboard('headers')">Copy JSON</button>
            </div>
            <div class="section-content">
                @foreach($data['headers'] as $key => $values)
                <div class="key-value">
                    <div class="key">{{ $key }}:</div>
                    <div class="value">
                        @if(is_array($values))
                            {{ implode(', ', $values) }}
                        @else
                            {{ $values }}
                        @endif
                    </div>
                </div>
                @endforeach
                <div class="json-block" id="headers" style="margin-top: 15px;">
                    <pre>{{ json_encode($data['headers'], JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
        </div>

        <!-- Query Parameters -->
        @if(!empty($data['query_params']))
        <div class="section">
            <div class="section-header">
                <span>🔗 Query Parameters</span>
            </div>
            <div class="section-content">
                @foreach($data['query_params'] as $key => $value)
                <div class="key-value">
                    <div class="key">{{ $key }}:</div>
                    <div class="value">{{ $value }}</div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Full Debug Dump -->
        <div class="section">
            <div class="section-header">
                <span>🗂️ Complete Debug Dump</span>
                <button class="copy-btn" onclick="copyToClipboard('full-dump')">Copy All</button>
            </div>
            <div class="section-content">
                <div class="json-block" id="full-dump">
                    <pre>{{ json_encode($data, JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px; color: #858585; font-size: 14px;">
            <p>💾 All data has been saved to: <code style="background: #252526; padding: 2px 6px; border-radius: 3px;">storage/logs/orthanc-debug.log</code></p>
            <p style="margin-top: 10px;">📝 Also logged to: <code style="background: #252526; padding: 2px 6px; border-radius: 3px;">storage/logs/laravel.log</code></p>
        </div>
    </div>

    <script>
        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;
            
            navigator.clipboard.writeText(text).then(() => {
                const btn = event.target;
                const originalText = btn.textContent;
                btn.textContent = '✓ Copied!';
                btn.style.background = '#1a7f37';
                
                setTimeout(() => {
                    btn.textContent = originalText;
                    btn.style.background = '#0e639c';
                }, 2000);
            }).catch(err => {
                alert('Failed to copy: ' + err);
            });
        }
    </script>
</body>
</html>
