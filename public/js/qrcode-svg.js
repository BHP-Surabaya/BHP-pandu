/**
 * Lightweight offline QR Code SVG generator (Model 2, Byte mode, ECC-L/M).
 * Keeps TOTP secrets 100% local in the browser with zero external requests.
 */
(function (global) {
    'use strict';

    var EXP = new Array(256);
    var LOG = new Array(256);
    for (var i = 0; i < 8; i++) EXP[i] = 1 << i;
    for (var i = 8; i < 256; i++) EXP[i] = EXP[i - 4] ^ EXP[i - 5] ^ EXP[i - 6] ^ EXP[i - 8];
    for (var i = 0; i < 255; i++) LOG[EXP[i]] = i;

    function gfMul(a, b) {
        return (a === 0 || b === 0) ? 0 : EXP[(LOG[a] + LOG[b]) % 255];
    }

    function polyMul(a, b) {
        var res = new Array(a.length + b.length - 1).fill(0);
        for (var i = 0; i < a.length; i++) {
            for (var j = 0; j < b.length; j++) {
                res[i + j] ^= gfMul(a[i], b[j]);
            }
        }
        return res;
    }

    function rsGenPoly(ecLen) {
        var poly = [1];
        for (var i = 0; i < ecLen; i++) {
            poly = polyMul(poly, [1, EXP[i]]);
        }
        return poly;
    }

    function rsEncode(data, ecLen) {
        var gen = rsGenPoly(ecLen);
        var buf = data.slice().concat(new Array(ecLen).fill(0));
        for (var i = 0; i < data.length; i++) {
            var coef = buf[i];
            if (coef !== 0) {
                for (var j = 0; j < gen.length; j++) {
                    buf[i + j] ^= gfMul(gen[j], coef);
                }
            }
        }
        return buf.slice(data.length);
    }

    // Version 1..10 ECC-M capacities (bytes), total data codewords, and RS block specs [count, dataPerBlock, ecPerBlock]
    var SPECS = [
        null,
        { cap: 14, ec: 10, blocks: [[1, 16, 10]] },
        { cap: 26, ec: 16, blocks: [[1, 28, 16]] },
        { cap: 42, ec: 26, blocks: [[1, 44, 26]] },
        { cap: 62, ec: 18, blocks: [[2, 32, 18]] },
        { cap: 84, ec: 24, blocks: [[2, 43, 24]] },
        { cap: 106, ec: 16, blocks: [[4, 27, 16]] },
        { cap: 122, ec: 18, blocks: [[4, 31, 18]] },
        { cap: 152, ec: 22, blocks: [[2, 38, 22], [2, 39, 22]] },
        { cap: 180, ec: 22, blocks: [[3, 36, 22], [2, 37, 22]] },
        { cap: 213, ec: 26, blocks: [[4, 43, 26], [1, 44, 26]] }
    ];

    var ALIGN = [
        [], [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34],
        [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]
    ];

    function utf8Bytes(str) {
        var bytes = [];
        for (var i = 0; i < str.length; i++) {
            var c = str.charCodeAt(i);
            if (c < 0x80) bytes.push(c);
            else if (c < 0x800) { bytes.push(0xc0 | (c >> 6), 0x80 | (c & 0x3f)); }
            else { bytes.push(0xe0 | (c >> 12), 0x80 | ((c >> 6) & 0x3f), 0x80 | (c & 0x3f)); }
        }
        return bytes;
    }

    function encodeData(bytes, version) {
        var spec = SPECS[version];
        var totalData = 0;
        spec.blocks.forEach(function (b) { totalData += b[0] * b[1]; });

        var bits = [];
        function pushBits(val, len) {
            for (var i = len - 1; i >= 0; i--) bits.push((val >> i) & 1);
        }

        pushBits(4, 4); // Byte mode
        pushBits(bytes.length, version <= 9 ? 8 : 16);
        for (var i = 0; i < bytes.length; i++) pushBits(bytes[i], 8);

        var maxBits = totalData * 8;
        var termLen = Math.min(4, maxBits - bits.length);
        pushBits(0, termLen);
        while (bits.length % 8 !== 0) bits.push(0);

        var codewords = [];
        for (var i = 0; i < bits.length; i += 8) {
            var byte = 0;
            for (var j = 0; j < 8; j++) byte = (byte << 1) | bits[i + j];
            codewords.push(byte);
        }
        var pad = [0xec, 0x11], pi = 0;
        while (codewords.length < totalData) {
            codewords.push(pad[pi % 2]);
            pi++;
        }

        var dataBlocks = [], ecBlocks = [], offset = 0;
        spec.blocks.forEach(function (b) {
            for (var n = 0; n < b[0]; n++) {
                var block = codewords.slice(offset, offset + b[1]);
                offset += b[1];
                dataBlocks.push(block);
                ecBlocks.push(rsEncode(block, b[2]));
            }
        });

        var finalBytes = [];
        var maxDataLen = Math.max.apply(null, dataBlocks.map(function (b) { return b.length; }));
        for (var i = 0; i < maxDataLen; i++) {
            dataBlocks.forEach(function (b) { if (i < b.length) finalBytes.push(b[i]); });
        }
        var maxEcLen = ecBlocks[0].length;
        for (var i = 0; i < maxEcLen; i++) {
            ecBlocks.forEach(function (b) { if (i < b.length) finalBytes.push(b[i]); });
        }
        return finalBytes;
    }

    function buildMatrix(version, dataBytes) {
        var size = version * 4 + 17;
        var mat = Array.from({ length: size }, function () { return new Array(size).fill(null); });
        var reserved = Array.from({ length: size }, function () { return new Array(size).fill(false); });

        function setMod(r, c, val, res) {
            if (r < 0 || r >= size || c < 0 || c >= size) return;
            mat[r][c] = val;
            if (res) reserved[r][c] = true;
        }

        function drawFinder(tr, tc) {
            for (var r = -1; r <= 7; r++) {
                for (var c = -1; c <= 7; c++) {
                    var inBox = r >= 0 && r <= 6 && c >= 0 && c <= 6;
                    var border = r === 0 || r === 6 || c === 0 || c === 6;
                    var center = r >= 2 && r <= 4 && c >= 2 && c <= 4;
                    setMod(tr + r, tc + c, inBox && (border || center) ? 1 : 0, true);
                }
            }
        }

        drawFinder(0, 0);
        drawFinder(0, size - 7);
        drawFinder(size - 7, 0);

        // Alignment patterns (draw before timing so centers on row/col 6 are not skipped)
        var pts = ALIGN[version];
        for (var i = 0; i < pts.length; i++) {
            for (var j = 0; j < pts.length; j++) {
                var ar = pts[i], ac = pts[j];
                if (reserved[ar][ac]) continue;
                for (var dr = -2; dr <= 2; dr++) {
                    for (var dc = -2; dc <= 2; dc++) {
                        var isDark = Math.max(Math.abs(dr), Math.abs(dc)) !== 1;
                        setMod(ar + dr, ac + dc, isDark ? 1 : 0, true);
                    }
                }
            }
        }

        // Timing patterns
        for (var i = 8; i < size - 8; i++) {
            if (!reserved[6][i]) setMod(6, i, i % 2 === 0 ? 1 : 0, true);
            if (!reserved[i][6]) setMod(i, 6, i % 2 === 0 ? 1 : 0, true);
        }

        // Dark module & reserve format/version areas
        setMod(size - 8, 8, 1, true);
        for (var i = 0; i < 9; i++) {
            if (!reserved[8][i]) reserved[8][i] = true;
            if (!reserved[i][8]) reserved[i][8] = true;
        }
        for (var i = 0; i < 8; i++) {
            reserved[8][size - 1 - i] = true;
            reserved[size - 1 - i][8] = true;
        }
        if (version >= 7) {
            var vbits = [0, 0, 0, 0, 0, 0, 0, 0x07c94, 0x085bc, 0x09a99, 0x0a4d3][version];
            for (var i = 0; i < 18; i++) {
                var bit = (vbits >> i) & 1;
                var r = Math.floor(i / 3), c = size - 11 + (i % 3);
                setMod(r, c, bit, true);
                setMod(c, r, bit, true);
            }
        }

        // Place data bits
        var bitIdx = 0, totalBits = dataBytes.length * 8;
        var up = true;
        for (var col = size - 1; col >= 1; col -= 2) {
            if (col === 6) col--;
            for (var step = 0; step < size; step++) {
                var r = up ? size - 1 - step : step;
                for (var dc = 0; dc < 2; dc++) {
                    var c = col - dc;
                    if (!reserved[r][c]) {
                        var b = bitIdx < totalBits ? (dataBytes[bitIdx >> 3] >> (7 - (bitIdx & 7))) & 1 : 0;
                        mat[r][c] = b;
                        bitIdx++;
                    }
                }
            }
            up = !up;
        }

        // Mask 0 ( (r + c) % 2 === 0 ) & ECC-M format bits
        var mask = 0;
        for (var r = 0; r < size; r++) {
            for (var c = 0; c < size; c++) {
                if (!reserved[r][c] && (r + c) % 2 === 0) {
                    mat[r][c] ^= 1;
                }
            }
        }

        // Format info for ECC-M (00) + mask 0 (000) -> 0x5412 (MSB-first: bit 14..0)
        var fmt = 0x5412;
        for (var i = 0; i < 15; i++) {
            var bit = (fmt >> (14 - i)) & 1;

            // Copy 1: top-left
            if (i < 6) mat[8][i] = bit;
            else if (i < 8) mat[8][i + 1] = bit;
            else if (i === 8) mat[7][8] = bit;
            else mat[14 - i][8] = bit;

            // Copy 2: bottom-left & top-right
            if (i < 7) mat[size - 1 - i][8] = bit;
            else mat[8][size - 15 + i] = bit;
        }

        return mat;
    }

    global.renderQrCodeSvg = function (container, text, sizePx) {
        if (!container || !text) return;
        var bytes = utf8Bytes(text);
        var version = 1;
        while (version < SPECS.length && SPECS[version].cap < bytes.length) version++;
        if (version >= SPECS.length) return;

        var dataBytes = encodeData(bytes, version);
        var mat = buildMatrix(version, dataBytes);
        var n = mat.length;
        var quiet = 4;
        var total = n + quiet * 2;
        var paths = [];
        for (var r = 0; r < n; r++) {
            for (var c = 0; c < n; c++) {
                if (mat[r][c] === 1) {
                    paths.push('M' + (c + quiet) + ',' + (r + quiet) + 'h1v1h-1z');
                }
            }
        }
        var dim = sizePx || 192;
        container.innerHTML =
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + total + ' ' + total + '" width="' + dim + '" height="' + dim + '" shape-rendering="crispEdges" role="img" aria-label="QR Code Google Authenticator">' +
            '<rect width="100%" height="100%" fill="#ffffff"/>' +
            '<path d="' + paths.join('') + '" fill="#0f172a"/>' +
            '</svg>';
    };
})(window);
