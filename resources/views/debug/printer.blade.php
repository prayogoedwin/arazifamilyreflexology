<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Thermal - Web Serial API</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 p-6">
    <div class="max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold mb-4">🖨️ Thermal Printer (Web Serial)</h1>

        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <div class="flex gap-2 mb-4">
                <button id="btnConnect" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    🔌 Connect Printer
                </button>
                <button id="btnDisconnect" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700" disabled>
                    ⛔ Disconnect
                </button>
                <span id="status" class="self-center text-sm text-gray-600">Status: Disconnected</span>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Nama Toko</label>
                    <input id="storeName" type="text" value="TOKO CONTOH"
                        class="w-full border rounded px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">No. Transaksi</label>
                    <input id="trxNo" type="text" value="TRX-001"
                        class="w-full border rounded px-3 py-2">
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium mb-1">Items (pisahkan dengan koma)</label>
                <textarea id="items" rows="3"
                    class="w-full border rounded px-3 py-2">Kopi Susu:2:15000
Roti Bakar:1:20000
Nasi Goreng:1:25000</textarea>
            </div>

            <div class="mt-4 flex gap-2">
                <button id="btnPrint" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                    🖨️ Print Struk
                </button>
                <button id="btnTest" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                    🧪 Test Print
                </button>
            </div>
        </div>
    </div>

    <script>
        // ============ ESC/POS Commands ============
        const ESC = 0x1B;
        const GS = 0x1D;
        const LF = 0x0A;
        const CR = 0x0D;

        const ESCPOS = {
            init: [ESC, 0x40], // Initialize
            alignLeft: [ESC, 0x61, 0x00],
            alignCenter: [ESC, 0x61, 0x01],
            alignRight: [ESC, 0x61, 0x02],
            boldOn: [ESC, 0x45, 0x01],
            boldOff: [ESC, 0x45, 0x00],
            doubleOn: [ESC, 0x21, 0x30], // Double width + height
            doubleOff: [ESC, 0x21, 0x00],
            underlineOn: [ESC, 0x2D, 0x01],
            underlineOff: [ESC, 0x2D, 0x00],
            feed: [LF],
            feedLines: (n) => [ESC, 0x64, n], // Feed n lines
            cut: [GS, 0x56, 0x42, 0x00], // Full cut
            cutPartial: [GS, 0x56, 0x01], // Partial cut
            // Font size (58mm: 32 chars, 80mm: 48 chars)
        };

        // ============ Serial Port Manager ============
        

        const btnConnect = document.getElementById('btnConnect');
        const btnDisconnect = document.getElementById('btnDisconnect');
        const btnPrint = document.getElementById('btnPrint');
        const btnTest = document.getElementById('btnTest');
        const statusEl = document.getElementById('status');

        function updateStatus(text, connected) {
            statusEl.textContent = `Status: ${text}`;
            statusEl.className = `self-center text-sm ${connected ? 'text-green-600' : 'text-gray-600'}`;
            btnDisconnect.disabled = !connected;
            btnConnect.disabled = connected;
        }

        // Cek dukungan browser
        if (!('usb' in navigator)) {
            alert('Browser tidak mendukung Web usb API. Gunakan Chrome/Edge terbaru.');
            btnConnect.disabled = true;
        }

        let device = null;
        let epOut = null;
        let ifaceNum = null;

        btnConnect.addEventListener('click', async () => {
            try {
                device = await navigator.usb.requestDevice({
                    filters: []
                });
                await device.open();
                if (device.configuration === null) await device.selectConfiguration(1);

                // Cari interface yang punya endpoint bulk OUT (prioritas class 7 = printer)
                let found = null;
                for (const iface of device.configuration.interfaces) {
                    for (const alt of iface.alternates) {
                        const ep = alt.endpoints.find(e => e.direction === 'out' && e.type === 'bulk');
                        if (ep && (!found || alt.interfaceClass === 7)) {
                            found = {
                                num: iface.interfaceNumber,
                                alt: alt.alternateSetting,
                                ep: ep.endpointNumber
                            };
                        }
                    }
                }
                if (!found) throw new Error('Endpoint OUT tidak ditemukan');

                await device.claimInterface(found.num);
                if (found.alt !== 0) await device.selectAlternateInterface(found.num, found.alt);

                ifaceNum = found.num;
                epOut = found.ep;
                updateStatus(`Connected (${device.productName || 'USB'})`, true);
            } catch (err) {
                console.error(err);
                alert('Gagal connect: ' + err.message);
                try {
                    await device?.close();
                } catch {}
                device = null;
            }
        });

        btnDisconnect.addEventListener('click', async () => {
            try {
                if (device) {
                    await device.releaseInterface(ifaceNum);
                    await device.close();
                }
            } catch (err) {
                console.error(err);
            }
            device = null;
            epOut = null;
            ifaceNum = null;
            updateStatus('Disconnected', false);
        });

        // ============ Helper: Text to Uint8Array ============
        function textBytes(text) {
            // Encode UTF-8 ke bytes
            return new TextEncoder().encode(text);
        }

        function concatBytes(...arrays) {
            const total = arrays.reduce((sum, a) => sum + a.length, 0);
            const out = new Uint8Array(total);
            let off = 0;
            for (const a of arrays) {
                out.set(a, off);
                off += a.length;
            }
            return out;
        }

        // ============ Format Line (kiri-kanan) ============
        // width: 32 untuk 58mm, 48 untuk 80mm
        function lineLR(left, right, width = 32) {
            const space = width - left.length - right.length;
            if (space <= 0) return left + ' ' + right + '\n';
            return left + ' '.repeat(space) + right + '\n';
        }

        function divider(char = '-', width = 32) {
            return char.repeat(width) + '\n';
        }

        // ============ Kirim Bytes ke Printer ============
        async function sendBytes(bytes) {
            if (!device || epOut === null) throw new Error('Printer belum connect');
            const CHUNK = 512;
            for (let i = 0; i < bytes.length; i += CHUNK) {
                await device.transferOut(epOut, bytes.slice(i, i + CHUNK));
            }
        }
        // ============ Build Struk ============
        function buildReceipt() {
            const W = 32; // 58mm = 32, ganti 48 untuk 80mm
            const store = document.getElementById('storeName').value;
            const trxNo = document.getElementById('trxNo').value;
            const raw = document.getElementById('items').value.trim().split('\n');

            const parts = [];

            // Init
            parts.push(new Uint8Array(ESCPOS.init));

            // Header
            parts.push(new Uint8Array(ESCPOS.alignCenter));
            parts.push(new Uint8Array(ESCPOS.boldOn));
            parts.push(new Uint8Array(ESCPOS.doubleOn));
            parts.push(textBytes(store + '\n'));
            parts.push(new Uint8Array(ESCPOS.doubleOff));
            parts.push(new Uint8Array(ESCPOS.boldOff));
            parts.push(textBytes('Jl. Contoh No. 123, Jakarta\n'));
            parts.push(textBytes('Telp: 021-1234567\n'));
            parts.push(textBytes(divider('=', W)));

            // Info
            parts.push(new Uint8Array(ESCPOS.alignLeft));
            const now = new Date().toLocaleString('id-ID');
            parts.push(textBytes(lineLR('No', trxNo, W)));
            parts.push(textBytes(lineLR('Tgl', now, W)));
            parts.push(textBytes(divider('-', W)));

            // Items
            let total = 0;
            for (const row of raw) {
                const [name, qty, price] = row.split(':');
                const q = parseInt(qty) || 1;
                const p = parseInt(price) || 0;
                const subtotal = q * p;
                total += subtotal;

                parts.push(textBytes(name.trim() + '\n'));
                parts.push(textBytes(lineLR(`  ${q} x ${p.toLocaleString('id-ID')}`,
                    subtotal.toLocaleString('id-ID'), W)));
            }

            parts.push(textBytes(divider('-', W)));

            // Total
            parts.push(new Uint8Array(ESCPOS.boldOn));
            parts.push(textBytes(lineLR('TOTAL', 'Rp ' + total.toLocaleString('id-ID'), W)));
            parts.push(new Uint8Array(ESCPOS.boldOff));

            parts.push(textBytes(divider('=', W)));

            // Footer
            parts.push(new Uint8Array(ESCPOS.alignCenter));
            parts.push(textBytes('Terima Kasih \n'));
            parts.push(textBytes('Selamat Berbelanja Kembali\n'));

            // Feed & Cut
            parts.push(new Uint8Array(ESCPOS.feedLines(4)));
            parts.push(new Uint8Array(ESCPOS.cut));

            return concatBytes(...parts);
        }

        // ============ Print ============
        btnPrint.addEventListener('click', async () => {
            try {
                const bytes = buildReceipt();
                await sendBytes(bytes);
                alert('✅ Struk berhasil dicetak!');
            } catch (err) {
                console.error(err);
                alert('❌ Gagal print: ' + err.message);
            }
        });

        btnTest.addEventListener('click', async () => {
            try {
                const parts = [
                    new Uint8Array(ESCPOS.init),
                    new Uint8Array(ESCPOS.alignCenter),
                    new Uint8Array(ESCPOS.boldOn),
                    new Uint8Array(ESCPOS.doubleOn),
                    textBytes('TEST PRINT\n'),
                    new Uint8Array(ESCPOS.doubleOff),
                    new Uint8Array(ESCPOS.boldOff),
                    textBytes('Web Serial API + ESC/POS\n'),
                    textBytes(divider('=', 32)),
                    textBytes('Jika Anda melihat ini,\nprinter berfungsi dengan baik.\n'),
                    new Uint8Array(ESCPOS.feedLines(4)),
                    new Uint8Array(ESCPOS.cut),
                ];
                await sendBytes(concatBytes(...parts));
            } catch (err) {
                alert('❌ ' + err.message);
            }
        });
    </script>
</body>

</html>