const { default: makeWASocket, useMultiFileAuthState, DisconnectReason } = require('@whiskeysockets/baileys');
const mysql = require('mysql2/promise');
const pino = require('pino');
const qrcode = require('qrcode-terminal');
const fs = require('fs');
const path = require('path');

const IMAGEN_PRODUCTOS = path.join(__dirname, '..', 'imagen', 'productos_one4cars.jpg');
const LEYENDA_IMAGEN = '🌟 *SevenCorp* 🌟\nTenemos los mejores productos para ti. ¡Pregunta por nuestras ofertas!';

// ==========================================
// CONFIGURACIÓN
// ==========================================
const dbConfig = {
    host: 'localhost',
    user: 'root',
    password: '',
    database: 'venezon'
};

const INTERVALO_REVISION = 60000; // Revisar la DB cada 60 segundos
const DELAY_ENTRE_MENSAJES = 8000; // 8 segundos entre mensajes (Súper Seguro Anti-Ban)
const LIMITE_POR_CICLO = 10;       // Máximo 10 mensajes por ciclo para no saturar el socket
const FECHA_INICIO_NOTIFICACION = process.env.NOTIFICAR_DESDE || '2026-12-16';
const SOLO_FACTURA = Number(process.env.NOTIFICAR_SOLO_FACTURA || 0);
const sleep = (ms) => new Promise(res => setTimeout(res, ms));

// ==========================================
// BD REMOTA + COLA DE REINTENTOS
// El notificador del hosting/Render se desactiva: este es el único que escribe
// whatsapp_notificado / whatsapp_mora, y lo hace en LOCAL y REMOTO.
// ==========================================
const ARCHIVO_CONEXION_REMOTA = path.join(__dirname, '..', 'coneccion', 'conexion2.php');
const ARCHIVO_COLA_REMOTA = path.join(__dirname, 'sync_remote_queue.json');
const CAMPOS_PERMITIDOS = new Set(['whatsapp_notificado', 'whatsapp_mora']);

function configRemota() {
    const txt = fs.readFileSync(ARCHIVO_CONEXION_REMOTA, 'utf8');
    const usuario = (txt.match(/\$usuario_db\s*=\s*'([^']+)'/) || [])[1];
    const password = (txt.match(/\$contrasena_db\s*=\s*'([^']+)'/) || [])[1];
    const host = (txt.match(/host=([^;]+)/) || [])[1];
    const database = (txt.match(/dbname=([^']+)/) || [])[1];
    if (!usuario || !password || !host || !database) {
        throw new Error('No se pudo leer la conexión remota desde conexion2.php');
    }
    return { host, user: usuario, password, database, waitForConnections: true, connectionLimit: 2 };
}

function leerCola() {
    if (!fs.existsSync(ARCHIVO_COLA_REMOTA)) return [];
    try {
        const datos = JSON.parse(fs.readFileSync(ARCHIVO_COLA_REMOTA, 'utf8'));
        return Array.isArray(datos) ? datos : [];
    } catch (e) {
        console.error('⚠️ No se pudo leer la cola remota:', e.message);
        return [];
    }
}

function guardarCola(items) {
    const tmp = ARCHIVO_COLA_REMOTA + '.tmp';
    fs.writeFileSync(tmp, JSON.stringify(items, null, 2), 'utf8');
    fs.renameSync(tmp, ARCHIVO_COLA_REMOTA);
}

function encolarRemote(campo, id, nroFactura) {
    if (!CAMPOS_PERMITIDOS.has(campo)) throw new Error('Campo no permitido en la cola: ' + campo);
    const items = leerCola();
    if (items.some(x => x.campo === campo && Number(x.id) === Number(id))) return;
    items.push({
        campo: campo,
        id: Number(id),
        nro_factura: nroFactura || null,
        fecha: new Date().toISOString(),
        intentos: 0
    });
    guardarCola(items);
}

async function procesarColaRemota(poolRemoto) {
    if (!poolRemoto) return;
    const items = leerCola();
    if (!items.length) return;

    const pendientes = [];
    for (const item of items) {
        try {
            await poolRemoto.execute(
                `UPDATE tab_facturas SET ${item.campo} = 'SI' WHERE id_factura = ?`,
                [item.id]
            );
        } catch (e) {
            item.intentos = Number(item.intentos || 0) + 1;
            item.error = String(e.message || e).slice(0, 200);
            pendientes.push(item);
        }
    }
    guardarCola(pendientes);
    const ok = items.length - pendientes.length;
    if (ok > 0) console.log(`✅ Cola remota: ${ok} marca(s) aplicada(s).`);
}

async function marcarEnAmbas(poolLocal, poolRemoto, campo, id, nroFactura) {
    if (!CAMPOS_PERMITIDOS.has(campo)) throw new Error('Campo no permitido: ' + campo);
    const sql = `UPDATE tab_facturas SET ${campo} = 'SI' WHERE id_factura = ?`;

    try {
        await poolLocal.execute(sql, [id]);
    } catch (e) {
        console.error(`❌ No se pudo marcar ${campo} en LOCAL, factura #${nroFactura}: ${e.message}`);
        return false;
    }

    try {
        if (!poolRemoto) throw new Error('BD remota no disponible');
        await poolRemoto.execute(sql, [id]);
        return true;
    } catch (e) {
        encolarRemote(campo, id, nroFactura);
        console.warn(`⚠️ ${campo} remoto pendiente, factura #${nroFactura}: ${e.message}`);
        return false;
    }
}

/**
 * FUNCIÓN DE NORMALIZACIÓN DE TELÉFONOS
 */
function cleanPhone(phone) {
    if (!phone) return null;
    let clean = String(phone).replace(/\D/g, '');
    if (clean.length === 0) return null;
    if (clean.startsWith('580')) {
        clean = '58' + clean.substring(3);
    } else if (clean.startsWith('0')) {
        clean = '58' + clean.substring(1);
    } else if (clean.startsWith('58')) {
        // ya tiene código de Venezuela
    } else if (clean.length === 10) {
        clean = '58' + clean;
    }
    // Códigos internacionales (1, 34, ...) se dejan tal cual.
    return clean;
}

function formatPhone(phone) {
    const clean = cleanPhone(phone);
    return clean ? `${clean}@s.whatsapp.net` : null;
}

// ==========================================
// BLOQUEO TEMPORAL DE NOTIFICACIONES
// Rango inclusivo en fecha de Venezuela (America/Caracas).
// ==========================================
const BLOQUEOS_NOTIFICACIONES = [
    { numero: '584142531553', desde: '2026-12-17', hasta: '2027-01-11', motivo: 'Bloqueo temporal solicitado' }
];

function fechaCaracasHoy() {
    try {
        const s = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'America/Caracas', year: 'numeric', month: '2-digit', day: '2-digit'
        }).format(new Date());
        if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
    } catch (e) {}
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function telefonoBloqueado(phone, fecha = fechaCaracasHoy()) {
    const num = cleanPhone(phone);
    if (!num) return null;
    for (const b of BLOQUEOS_NOTIFICACIONES) {
        if (num === cleanPhone(b.numero) && fecha >= b.desde && fecha <= b.hasta) return b;
    }
    return null;
}

function jidBloqueado(jid, fecha = fechaCaracasHoy()) {
    if (!jid) return null;
    const base = String(jid).split('@')[0].split(':')[0];
    return telefonoBloqueado(base, fecha);
}

async function resolverJid(sock, phones) {
    const nums = [...new Set((phones || []).map(cleanPhone).filter(Boolean))];
    const fecha = fechaCaracasHoy();
    for (const num of nums) {
        const bloqueo = telefonoBloqueado(num, fecha);
        if (bloqueo) {
            console.log(`[Bloqueo] Notificación omitida para ${num} hasta ${bloqueo.hasta}.`);
            continue;
        }
        try {
            const res = await sock.onWhatsApp(num);
            const hit = Array.isArray(res) ? res.find(x => x && x.exists) : null;
            if (hit && hit.jid) return hit.jid;
        } catch (e) {
            // Si la consulta falla, se intenta el envío directo con este número.
            return `${num}@s.whatsapp.net`;
        }
    }
    return null;
}

async function enviarPrimero(sock, jids, payloadFn) {
    for (const jid of jids) {
        if (!jid) continue;
        const bloqueo = jidBloqueado(jid);
        if (bloqueo) {
            console.log(`[Bloqueo] Envío omitido a ${jid} hasta ${bloqueo.hasta}.`);
            continue;
        }
        try {
            await sock.sendMessage(jid, payloadFn());
            return true;
        } catch (e) {
            console.error(`No se pudo enviar a ${jid}: ${e.message}`);
        }
    }
    return false;
}

// ==========================================
// COMANDOS ADMIN (SALDO DEEPSEEK)
// ==========================================
const ADMIN_IDS = (process.env.ADMIN_WHATSAPP || '584123715550,584142531553')
    .split(',')
    .map(normalizarTelAdmin)
    .filter(Boolean);
const DEEPSEEK_KEY_FILE = path.join(__dirname, 'deepseek_key.txt');
const DEEPSEEK_BALANCE_URL = 'https://api.deepseek.com/user/balance';

function normalizarTelAdmin(v) {
    let d = String(v || '').replace(/\D/g, '');
    if (!d) return '';
    if (d.startsWith('580')) d = '58' + d.slice(3);
    if (d.startsWith('0')) d = '58' + d.slice(1);
    if (!d.startsWith('58') && d.length === 10) d = '58' + d;
    return d;
}

function leerDeepseekKey() {
    try {
        if (fs.existsSync(DEEPSEEK_KEY_FILE)) {
            const k = fs.readFileSync(DEEPSEEK_KEY_FILE, 'utf8').trim();
            if (k) return k;
        }
    } catch (e) {}
    return String(process.env.DEEPSEEK_API_KEY || '').trim();
}

async function consultarSaldoDeepSeek() {
    const key = leerDeepseekKey();
    if (!key) return { error: 'sin_key' };
    try {
        const ctrl = new AbortController();
        const timer = setTimeout(() => ctrl.abort(), 15000);
        const resp = await fetch(DEEPSEEK_BALANCE_URL, {
            headers: { Authorization: `Bearer ${key}`, Accept: 'application/json' },
            signal: ctrl.signal
        });
        clearTimeout(timer);
        if (!resp.ok) return { error: `http_${resp.status}` };
        const data = await resp.json();
        const info = data && Array.isArray(data.balance_infos) ? data.balance_infos[0] : null;
        if (!info) return { error: 'sin_datos' };
        const total = parseFloat(info.total_balance) || 0;
        return {
            saldo: total,
            currency: info.currency || 'USD',
            disponible: data.is_available !== false && total > 0
        };
    } catch (e) {
        return { error: e && e.name === 'AbortError' ? 'timeout' : String((e && e.message) || e) };
    }
}

function extraerTextoMensaje(m) {
    const msg = m && m.message;
    if (!msg) return '';
    return String(
        msg.conversation ||
        (msg.extendedTextMessage && msg.extendedTextMessage.text) ||
        (msg.imageMessage && msg.imageMessage.caption) ||
        (msg.videoMessage && msg.videoMessage.caption) ||
        ''
    ).trim();
}

function esNumeroAdmin(jid) {
    const raw = String(jid || '');
    const base = raw.split('@')[0].split(':')[0];
    return ADMIN_IDS.includes(normalizarTelAdmin(base));
}

function idsPosiblesMensaje(m) {
    const key = (m && m.key) || {};
    return [key.remoteJid, key.participant, key.remoteJidAlt, key.senderPn, key.participantAlt].filter(Boolean);
}

function esAdminMensaje(m) {
    return idsPosiblesMensaje(m).some(esNumeroAdmin);
}

async function responderComandoAdmin(sock, m, sockPropio) {
    const key = (m && m.key) || {};
    const remoteJid = key.remoteJid;
    if (!remoteJid) return;

    const texto = extraerTextoMensaje(m);
    const cmd = texto.toLowerCase().replace(/\s+/g, ' ').trim();
    if (!cmd) return;

    const comandosSaldo = new Set(['saldo', 'saldo ia', 'ia saldo', 'saldo deepseek', 'saldo deeepseek']);
    if (!comandosSaldo.has(cmd)) return;

    // Si el mensaje fue enviado por la propia cuenta, solo atender el chat consigo mismo.
    const senderIds = idsPosiblesMensaje(m).map(j => String(j).split('@')[0].split(':')[0]);
    const esAutoChat = key.fromMe && senderIds.some(id => normalizarTelAdmin(id) === normalizarTelAdmin(sockPropio));
    if (key.fromMe && !esAutoChat) return;
    if (!key.fromMe && !esAdminMensaje(m)) return;

    console.log(`[Saldo] Comando "${cmd}" de ${remoteJid}`);
    const r = await consultarSaldoDeepSeek();
    let respuesta;
    if (r.error) {
        let detalle = 'No pude consultar el saldo.';
        if (r.error === 'sin_key') detalle = 'Falta la API key de DeepSeek en el servidor.';
        else if (r.error === 'timeout') detalle = 'La consulta a DeepSeek tardó demasiado.';
        else if (String(r.error).startsWith('http_')) detalle = `DeepSeek respondió con error ${String(r.error).slice(5)}.`;
        respuesta = `🤖 *IA DeepSeek*\n\n⚠️ ${detalle}`;
    } else {
        respuesta = `🤖 *Estado de la IA DeepSeek*\n\n💰 Saldo disponible: *$${r.saldo.toFixed(2)} ${r.currency}*\n${r.disponible ? '✅ La IA puede responder.' : '⚠️ Saldo agotado: el bot responde en modo clásico.'}`;
    }

    try {
        await sock.sendMessage(remoteJid, { text: respuesta }, { quoted: m });
        console.log(`[Saldo] Respuesta enviada a ${remoteJid}: $${r.saldo !== undefined ? r.saldo.toFixed(2) : 'N/D'}`);
    } catch (e) {
        console.error(`[Saldo] No se pudo enviar respuesta: ${e.message}`);
    }
}

async function startNotificador() {
    console.log("\n⏳ [1/3] Iniciando sistema de notificaciones...");
    
    try {
        const { state, saveCreds } = await useMultiFileAuthState('auth_info_local');
        
        const sock = makeWASocket({
            auth: state,
            logger: pino({ level: 'silent' }),
            printQRInTerminal: false, 
            browser: ["Notificador Local", "Chrome", "1.0.0"],
            connectTimeoutMs: 60000, 
            defaultQueryTimeoutMs: 0,
            keepAliveIntervalMs: 10000,
        });

        sock.ev.on('creds.update', saveCreds);

        // Comandos administrativos entrantes (ej. "saldo" para ver el saldo de DeepSeek)
        sock.ev.on('messages.upsert', async (event) => {
            try {
                const tipo = event && event.type;
                if (tipo && tipo !== 'notify') return;
                const sockPropio = sock.user && sock.user.id
                    ? sock.user.id.split(':')[0].split('@')[0]
                    : '584127021516';
                for (const m of ((event && event.messages) || [])) {
                    if (!m || !m.message || !m.key) continue;
                    await responderComandoAdmin(sock, m, sockPropio);
                }
            } catch (e) {
                console.error('[Saldo] Error procesando mensaje entrante:', e.message);
            }
        });

        sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;
            
            if (qr) {
                console.log('\n--------------------------------------------------');
                console.log('👉 ESCANEA EL SIGUIENTE CÓDIGO QR CON EL CELULAR DE LA EMPRESA:');
                qrcode.generate(qr, { small: true });
                console.log('--------------------------------------------------\n');
            }

            if (connection === 'close') {
                const shouldReconnect = (lastDisconnect.error instanceof Error && lastDisconnect.error.message !== 'Logged Out');
                console.log(`⚠️ Conexión cerrada. Motivo: ${lastDisconnect?.error?.message || 'Desconocido'}`);
                
                if (shouldReconnect) {
                    console.log("🔄 Reiniciando conexión en 10 segundos...");
                    setTimeout(() => startNotificador(), 10000);
                } else {
                    console.log("❌ Sesión cerrada permanentemente. Borra la carpeta 'auth_info_local' y escanea el QR de nuevo.");
                }
            } 
            else if (connection === 'open') {
                console.log('\n***************************************************');
                console.log('🚀 ¡CONECTADO EXITOSAMENTE!');
                console.log('Sincronizando sesión... Espere 15 segundos.');
                console.log('***************************************************\n');
                
                await sleep(15000);
                
                console.log("✅ Sesión estable. Iniciando monitoreo de facturas...");
                // Ejecutar inmediatamente la primera vez
                procesarFacturas(sock);
                // Configurar el intervalo para las siguientes veces
                setInterval(() => procesarFacturas(sock), INTERVALO_REVISION);
            }
        });

        const survivalLog = setInterval(() => {
            if (!sock.user) {
                console.log("🕒 Sincronizando con WhatsApp... (Sigo vivo, no cierres la consola)");
            } else {
                clearInterval(survivalLog);
                console.log("✅ Socket listo y sincronizado.");
            }
        }, 15000);

    } catch (error) {
        console.error("❌ Error crítico en el arranque:", error);
    }
}

async function procesarFacturas(sock) {
    // MODIFICACIÓN AQUÍ: Eliminamos la validación estricta de sock.ws.readyState
    // Solo verificamos que el objeto sock y el usuario existan.
    if (!sock || !sock.user) {
        console.log("⏳ Esperando a que el usuario de WhatsApp esté disponible...");
        return;
    }

    let pool;
    let poolRemoto = null;
    try {
        pool = await mysql.createPool(dbConfig);

        try {
            poolRemoto = await mysql.createPool(configRemota());
            await poolRemoto.query('SELECT 1');
        } catch (e) {
            console.warn(`⚠️ BD remota no disponible: ${e.message}. Las marcas quedarán en cola para reintentar.`);
            poolRemoto = null;
        }

        await procesarColaRemota(poolRemoto);

        console.log(`🔍 ${new Date().toLocaleTimeString()} - Revisando base de datos...`);

        // --- 1. NOTIFICACIONES INMEDIATAS ---
        let whereNuevas = "f.pagada = 'NO' AND f.whatsapp_notificado = 'NO'";
        const paramsNuevas = [];
        if (SOLO_FACTURA) {
            whereNuevas += ' AND f.id_factura = ?';
            paramsNuevas.push(SOLO_FACTURA);
        } else {
            whereNuevas += ' AND f.fecha_reg >= ?';
            paramsNuevas.push(FECHA_INICIO_NOTIFICACION);
        }
        paramsNuevas.push(LIMITE_POR_CICLO);
        const [nuevas] = await pool.execute(
            `SELECT f.id_factura, f.nro_factura, f.total, f.id_cliente, f.id_vendedor
             FROM tab_facturas f
             WHERE ${whereNuevas}
             ORDER BY f.id_factura DESC LIMIT ?`,
            paramsNuevas
        );

        if (nuevas.length > 0) {
            console.log(`📩 Se encontraron ${nuevas.length} facturas nuevas para notificar.`);
            for (const f of nuevas) {
                await enviarNotificacionInmediata(sock, pool, poolRemoto, f);
                await sleep(DELAY_ENTRE_MENSAJES); 
            }
        }

        // --- 2. NOTIFICACIONES DE MORA (30 DÍAS) ---
        const [morosas] = await pool.execute(
            `SELECT f.id_factura, f.nro_factura, f.total, f.id_cliente, f.id_vendedor
             FROM tab_facturas f
             WHERE f.pagada = 'NO'
             AND f.whatsapp_mora = 'NO'
             AND f.fecha_reg >= ?
             AND DATEDIFF(CURDATE(), f.fecha_reg) >= 30
             ORDER BY f.fecha_reg ASC LIMIT ?`,
            [FECHA_INICIO_NOTIFICACION, LIMITE_POR_CICLO]
        );

        if (morosas.length > 0) {
            console.log(`🚩 Se encontraron ${morosas.length} facturas en mora.`);
            for (const f of morosas) {
                await enviarNotificacionMora(sock, pool, poolRemoto, f);
                await sleep(DELAY_ENTRE_MENSAJES);
            }
        }

    } catch (error) {
        console.error("❌ Error procesando facturas:", error.message);
    } finally {
        if (pool) await pool.end();
        if (poolRemoto) await poolRemoto.end();
    }

    if (SOLO_FACTURA) {
        await sleep(3000);
        console.log('Factura específica procesada; cerrando.');
        process.exit(0);
    }
}

async function enviarNotificacionInmediata(sock, pool, poolRemoto, factura) {
    try {
        const [[cliente]] = await pool.execute("SELECT nombres, celular, telefono FROM tab_clientes WHERE id_cliente = ?", [factura.id_cliente]);
        const [[vendedor]] = await pool.execute("SELECT nombre, celular_vendedor, telefono_vendedor FROM tab_vendedores WHERE id_vendedor = ?", [factura.id_vendedor]);

        if (cliente && vendedor) {
            const msgCliente = `📄 *Aviso de Facturación*\n\nHola *${cliente.nombres}*, se ha generado la factura *#${factura.nro_factura}* por un monto de *$${factura.total}*.`;
            const msgVendedor = `✅ *Nueva Venta*\n\nHola *${vendedor.nombre}*, se ha emitido la factura *#${factura.nro_factura}* al cliente *${cliente.nombres}*.`;

            const jidCliente = await resolverJid(sock, [cliente.celular, cliente.telefono]);
            const jidVendedor = await resolverJid(sock, [vendedor.celular_vendedor, vendedor.telefono_vendedor]);

            if (!jidCliente) {
                console.error(`No se encontró WhatsApp del cliente para factura #${factura.nro_factura}`);
                return;
            }

            const clienteOk = await enviarPrimero(sock, [jidCliente], () => {
                if (fs.existsSync(IMAGEN_PRODUCTOS)) {
                    return { image: fs.readFileSync(IMAGEN_PRODUCTOS), caption: msgCliente + '\n\n' + LEYENDA_IMAGEN };
                }
                return { text: msgCliente };
            });

            let adminOk = false;
            if (jidVendedor) {
                adminOk = await enviarPrimero(sock, [jidVendedor], () => ({ text: msgVendedor }));
            }

            if (!clienteOk) {
                console.error(`No se pudo enviar WhatsApp al cliente de factura #${factura.nro_factura}`);
                return;
            }

            await marcarEnAmbas(pool, poolRemoto, 'whatsapp_notificado', factura.id_factura, factura.nro_factura);
            if (!adminOk) console.warn(`No se pudo notificar al administrador/vendedor de factura #${factura.nro_factura}`);
            console.log(`[Inmediata] ✅ Enviada factura #${factura.nro_factura}`);
        }
    } catch (e) { console.error(`❌ Error enviando factura ${factura.id_factura}:`, e.message); }
}

async function enviarNotificacionMora(sock, pool, poolRemoto, factura) {
    try {
        const [[cliente]] = await pool.execute("SELECT nombres, celular, telefono FROM tab_clientes WHERE id_cliente = ?", [factura.id_cliente]);
        const [[vendedor]] = await pool.execute("SELECT nombre, celular_vendedor, telefono_vendedor FROM tab_vendedores WHERE id_vendedor = ?", [factura.id_vendedor]);

        if (cliente && vendedor) {
            const msgCliente = `⚠️ *RECORDATORIO DE PAGO*\n\nEstimado *${cliente.nombres}*, le informamos que su factura *#${factura.nro_factura}* presenta un retraso de más de 30 días. Monto: *$${factura.total}*.`;
            const msgVendedor = `🚩 *ALERTA DE MORA*\n\nHola *${vendedor.nombre}*, el cliente *${cliente.nombres}* tiene la factura *#${factura.nro_factura}* vencida.`;

            const jidCliente = await resolverJid(sock, [cliente.celular, cliente.telefono]);
            const jidVendedor = await resolverJid(sock, [vendedor.celular_vendedor, vendedor.telefono_vendedor]);

            if (!jidCliente) {
                console.error(`No se encontró WhatsApp del cliente para factura #${factura.nro_factura}`);
                return;
            }

            const clienteOk = await enviarPrimero(sock, [jidCliente], () => {
                if (fs.existsSync(IMAGEN_PRODUCTOS)) {
                    return { image: fs.readFileSync(IMAGEN_PRODUCTOS), caption: msgCliente + '\n\n' + LEYENDA_IMAGEN };
                }
                return { text: msgCliente };
            });

            let adminOk = false;
            if (jidVendedor) {
                adminOk = await enviarPrimero(sock, [jidVendedor], () => ({ text: msgVendedor }));
            }

            if (!clienteOk) {
                console.error(`No se pudo enviar WhatsApp al cliente de factura #${factura.nro_factura}`);
                return;
            }

            await marcarEnAmbas(pool, poolRemoto, 'whatsapp_mora', factura.id_factura, factura.nro_factura);
            if (!adminOk) console.warn(`No se pudo notificar al administrador/vendedor de factura #${factura.nro_factura}`);
            console.log(`[Mora] ✅ Enviada factura #${factura.nro_factura}`);
        }
    } catch (e) { console.error(`❌ Error mora factura ${factura.id_factura}:`, e.message); }
}

if (require.main === module) {
    startNotificador();
}

module.exports = {
    responderComandoAdmin,
    consultarSaldoDeepSeek,
    esAdminMensaje,
    fechaCaracasHoy,
    telefonoBloqueado,
    jidBloqueado,
    resolverJid
};