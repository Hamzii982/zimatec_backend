import { BrowserQRCodeReader } from '@zxing/browser';

const video = document.getElementById('material-qr-scanner');
const scanButton = document.getElementById('material-qr-start');

if (video && scanButton) {
    const reportStatus = (status) => {
        document.dispatchEvent(new CustomEvent('fraesdata:qr-status', {
            detail: { status },
        }));
    };

    const reader = new BrowserQRCodeReader();
    let controls;
    let starting = false;
    let lastPayload = null;
    let lastSeenAt = 0;

    function stopScanner() {
        controls?.stop();
        controls = null;
        video.classList.remove('is-active');
        reportStatus('qrScannerPrompt');
    }

    scanButton.addEventListener('click', async () => {
        if (controls) {
            stopScanner();
            return;
        }

        if (starting) {
            return;
        }

        if (!window.isSecureContext) {
            reportStatus('qrScannerSecureContext');
            return;
        }

        if (!navigator.mediaDevices?.getUserMedia) {
            reportStatus('qrScannerUnsupported');
            return;
        }

        starting = true;
        reportStatus('qrScannerStarting');

        try {
            controls = await reader.decodeFromVideoDevice(undefined, video, (result) => {
                if (result) {
                    const payload = result.getText();
                    const now = Date.now();

                    if (payload !== lastPayload || now - lastSeenAt > 2000) {
                        lastPayload = payload;
                        document.dispatchEvent(new CustomEvent('fraesdata:qr-scanned', {
                            detail: { payload },
                        }));
                    }

                    lastSeenAt = now;
                } else if (Date.now() - lastSeenAt > 1200) {
                    lastPayload = null;
                }
            });
            video.classList.add('is-active');
            reportStatus('qrScannerReady');
        } catch (error) {
            console.error('Unable to start CNC material QR scanner.', error);
            reportStatus(error.name === 'NotAllowedError' ? 'qrScannerPermission' : 'qrScannerError');
        } finally {
            starting = false;
        }
    });

    window.addEventListener('pagehide', stopScanner, { once: true });
}
