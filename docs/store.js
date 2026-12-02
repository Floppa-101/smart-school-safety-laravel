(function (globalScope) {
    'use strict';

    const DB_STORAGE_KEY = 'ecims_schoolsafety_db_v1';
    const SESSION_STORAGE_KEY = 'ecims_schoolsafety_session_v1';

    const QUICK_LOGIN_ROLES = {
        super_admin: {
            role_id: 1,
            username: 'superadmin',
            title: 'super_admin',
            thai: 'ผู้ดูแลระบบสูงสุด',
            desc: 'จัดการระบบทั้งหมด ผู้ใช้ สิทธิ์ อาคาร และเหตุฉุกเฉิน',
            accent: '#7c3aed',
        },
        admin: {
            role_id: 2,
            username: 'admin',
            title: 'admin',
            thai: 'ผู้ดูแลความปลอดภัย',
            desc: 'ประกาศเหตุฉุกเฉิน จัดการอาคาร ห้อง และผู้ใช้งาน',
            accent: '#dc2626',
        },
        staff: {
            role_id: 3,
            username: 'staff01',
            title: 'staff',
            thai: 'เจ้าหน้าที่กู้ภัย / พยาบาล',
            desc: 'ติดตาม Rescue Monitor ดูตำแหน่งผู้ประสบเหตุ และเซนเซอร์',
            accent: '#0284c7',
        },
        teacher: {
            role_id: 4,
            username: 'teacher_danai',
            title: 'teacher',
            thai: 'ครู / บุคลากร',
            desc: 'รับแจ้งเตือน ยืนยันตำแหน่ง แจ้งเหตุ และส่งสัญญาณ SOS',
            accent: '#d97706',
        },
        student: {
            role_id: 4,
            username: 'student_tananya',
            title: 'student',
            thai: 'นักเรียน',
            desc: 'รับแจ้งเตือน ดูแผนผังหนีภัย ยืนยันความปลอดภัย และ SOS',
            accent: '#00a86b',
        },
    };

    const TYPE_THAI_NAMES = {
        fire: 'อัคคีภัย / ไฟไหม้ (Fire)',
        threat: 'บุคคลคุกคาม / ผู้บุกรุก (Active Threat)',
        earthquake: 'แผ่นดินไหว (Earthquake)',
        chemical: 'สารเคมีรั่วไหล (Chemical Leak)',
        general_emergency: 'เหตุฉุกเฉินทั่วไป (General Emergency)',
    };

    const NOTIF_TYPE_THAI = {
        fire: 'อัคคีภัย / ไฟไหม้',
        threat: 'ภัยคุกคามจากบุคคลภายนอก / ผู้บุกรุก',
        general_emergency: 'เหตุฉุกเฉินทั่วไป',
    };

    function getEngine() {
        if (typeof module !== 'undefined' && module.exports) {
            return require('./engine.js');
        }
        return globalScope.SpatialRiskEngine;
    }

    function createMemoryStorage() {
        const mem = {};
        return {
            getItem: (k) => (Object.prototype.hasOwnProperty.call(mem, k) ? mem[k] : null),
            setItem: (k, v) => { mem[k] = String(v); },
            removeItem: (k) => { delete mem[k]; },
        };
    }

    function getStorage() {
        try {
            if (typeof globalScope.localStorage !== 'undefined' && globalScope.localStorage !== null) {
                return globalScope.localStorage;
            }
        } catch (e) {
            // fallback to in-memory storage if blocked
        }
        if (!globalScope.__ecimsMemoryStorage) {
            globalScope.__ecimsMemoryStorage = createMemoryStorage();
        }
        return globalScope.__ecimsMemoryStorage;
    }

    function nowTimestamp() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    }

    function utcTimestamp() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())} ${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}:${pad(d.getUTCSeconds())}`;
    }

    function createSeedDb() {
        return {
            roles: [
                { role_id: 1, role_name: 'super_admin', description: 'Super Admin: จัดการระบบทั้งหมด เพิ่มผู้ดูแล กำหนดสิทธิ์และตั้งค่าอาคาร' },
                { role_id: 2, role_name: 'admin', description: 'Admin: ประกาศเหตุฉุกเฉิน ระบุจุดเกิดเหตุ จัดการสถานการณ์และติดตามข้อมูลผู้ใช้งาน' },
                { role_id: 3, role_name: 'staff', description: 'Staff: เจ้าหน้าที่ติดตามสถานการณ์ ดูข้อมูลที่ได้รับอนุญาต และรายงานผลการช่วยเหลือ' },
                { role_id: 4, role_name: 'user', description: 'User: นักเรียน/ครู/บุคลากร รับแจ้งเตือน ยืนยันตำแหน่ง แจ้งสถานะ และขอความช่วยเหลือ' },
            ],
            permissions: [
                { permission_id: 1, permission_name: 'manage_users', description: 'สร้าง แก้ไข ระงับบัญชีผู้ใช้งาน' },
                { permission_id: 2, permission_name: 'manage_roles', description: 'กำหนดบทบาทและสิทธิ์ผู้ใช้งาน' },
                { permission_id: 3, permission_name: 'manage_buildings', description: 'จัดการอาคาร ชั้น และห้อง' },
                { permission_id: 4, permission_name: 'announce_incident', description: 'ประกาศเหตุฉุกเฉินและกำหนดจุดเกิดเหตุ' },
                { permission_id: 5, permission_name: 'update_incident', description: 'เปลี่ยนสถานะเหตุการณ์และระงับเหตุ' },
                { permission_id: 6, permission_name: 'view_all_locations', description: 'ดูตำแหน่งและสถานะของผู้ใช้งานทุกคนบนแผนผัง' },
                { permission_id: 7, permission_name: 'record_assistance', description: 'บันทึกการตรวจสอบและผลการช่วยเหลือผู้ประสบเหตุ' },
                { permission_id: 8, permission_name: 'confirm_location', description: 'ยืนยันตำแหน่งและสถานะความปลอดภัยของตนเอง' },
                { permission_id: 9, permission_name: 'request_help', description: 'ส่งคำขอความช่วยเหลือฉุกเฉิน SOS' },
                { permission_id: 10, permission_name: 'view_reports', description: 'ดูรายงานเหตุการณ์และสถิติภาพรวม' },
            ],
            role_permissions: {
                1: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
                2: [1, 3, 4, 5, 6, 7, 8, 9, 10],
                3: [6, 7, 8, 9, 10],
                4: [8, 9],
            },
            users: [
                { user_id: 1, username: 'superadmin', full_name: 'ผู้ดูแลระบบสูงสุด (Super Admin)', role_id: 1, class_dept: 'ศูนย์เทคโนโลยีสารสนเทศ', phone: '081-111-0001', line_id: '@superadmin', status: 'active' },
                { user_id: 2, username: 'admin', full_name: 'อาจารย์ผู้ดูแลความปลอดภัย (Admin)', role_id: 2, class_dept: 'กลุ่มงานกิจการนักเรียน', phone: '081-111-0002', line_id: '@admin_safety', status: 'active' },
                { user_id: 3, username: 'staff01', full_name: 'เจ้าหน้าที่กู้ภัย/พยาบาล (Staff Somchai)', role_id: 3, class_dept: 'หน่วยปฐมพยาบาลและกู้ภัย', phone: '081-111-0003', line_id: '@staff_somchai', status: 'active' },
                { user_id: 4, username: 'teacher_danai', full_name: 'ครูดนัย รักษ์เรียน (Teacher)', role_id: 4, class_dept: 'กลุ่มสาระวิทยาศาสตร์และเทคโนโลยี', phone: '081-111-0004', line_id: '@danai_sci', status: 'active' },
                { user_id: 5, username: 'student_tananya', full_name: 'นางสาวธนัญญา สมหวัง (Student)', role_id: 4, class_dept: 'นักเรียน ชั้น ม.5/1', phone: '081-111-0005', line_id: '@tananya_s', status: 'active' },
                { user_id: 6, username: 'student_warayut', full_name: 'นายวรายุทธ อุทกภาชน์ (Student)', role_id: 4, class_dept: 'นักเรียน ชั้น ม.5/1', phone: '081-111-0006', line_id: '@warayut_u', status: 'active' },
                { user_id: 7, username: 'student_thanaphat', full_name: 'นายธนภัทร ทองเฟื่อง (Student)', role_id: 4, class_dept: 'นักเรียน ชั้น ม.5/1', phone: '081-111-0007', line_id: '@thanaphat_t', status: 'active' },
                { user_id: 8, username: 'student_sorawit', full_name: 'นายสรวิชญ์ ธาราอิสระ (Student)', role_id: 4, class_dept: 'นักเรียน ชั้น ม.5/2', phone: '081-111-0008', line_id: '@sorawit_th', status: 'active' },
            ],
            buildings: [
                { building_id: 1, building_name: 'อาคารเรียน 1 (ทวีธาภิเศก 3 ชั้น)', code: 'BLD-1', description: 'อาคารเรียนหลัก ประกอบด้วยห้องเรียน ห้องปฏิบัติการ และจุดรวมพล' },
            ],
            floors: [
                { floor_id: 1, building_id: 1, floor_number: 1, floor_name: 'ชั้น 1 (โถงอาคารและห้องพักครู)' },
                { floor_id: 2, building_id: 1, floor_number: 2, floor_name: 'ชั้น 2 (ห้องเรียนและห้องปฏิบัติการวิทยาศาสตร์)' },
                { floor_id: 3, building_id: 1, floor_number: 3, floor_name: 'ชั้น 3 (ห้องคอมพิวเตอร์และห้องเรียน)' },
                { floor_id: 4, building_id: 1, floor_number: 4, floor_name: 'ชั้น 4 (ห้องเรียนและพื้นที่กิจกรรม)' },
            ],
            rooms: [
                { room_id: 1, floor_id: 1, room_code: 'B1-F1-R101', room_name: 'ห้องเรียน 101 (ม.1/1)', room_type: 'classroom', map_position_x: 50, map_position_y: 40, width: 110, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 2, floor_id: 1, room_code: 'B1-F1-R102', room_name: 'ห้องเรียน 102 (ม.1/2)', room_type: 'classroom', map_position_x: 170, map_position_y: 40, width: 110, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 3, floor_id: 1, room_code: 'B1-F1-OFF1', room_name: 'ห้องพักครู / บริหาร', room_type: 'office', map_position_x: 290, map_position_y: 40, width: 130, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 4, floor_id: 1, room_code: 'B1-F1-COR1', room_name: 'โถงทางเดิน ชั้น 1', room_type: 'corridor', map_position_x: 50, map_position_y: 120, width: 370, height: 40, is_exit: 0, is_assembly_point: 0 },
                { room_id: 5, floor_id: 1, room_code: 'B1-F1-ST1', room_name: 'บันไดหลัก ชั้น 1', room_type: 'staircase', map_position_x: 430, map_position_y: 40, width: 60, height: 120, is_exit: 0, is_assembly_point: 0 },
                { room_id: 6, floor_id: 1, room_code: 'B1-F1-EXT1', room_name: 'ทางออกฉุกเฉินประตูหน้า', room_type: 'exit', map_position_x: 50, map_position_y: 170, width: 100, height: 45, is_exit: 1, is_assembly_point: 0 },
                { room_id: 7, floor_id: 1, room_code: 'B1-F1-ASM1', room_name: 'จุดรวมพล (ลานกิจกรรมกลางแจ้ง)', room_type: 'assembly_point', map_position_x: 200, map_position_y: 170, width: 220, height: 50, is_exit: 1, is_assembly_point: 1 },
                { room_id: 8, floor_id: 2, room_code: 'B1-F2-R201', room_name: 'ห้องเรียน 201 (ม.2/1)', room_type: 'classroom', map_position_x: 50, map_position_y: 40, width: 110, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 9, floor_id: 2, room_code: 'B1-F2-R202', room_name: 'ห้องเรียน 202 (ม.2/2)', room_type: 'classroom', map_position_x: 170, map_position_y: 40, width: 110, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 10, floor_id: 2, room_code: 'B1-F2-SCI1', room_name: 'ห้องปฏิบัติการวิทยาศาสตร์', room_type: 'lab', map_position_x: 290, map_position_y: 40, width: 130, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 11, floor_id: 2, room_code: 'B1-F2-COR2', room_name: 'โถงทางเดิน ชั้น 2', room_type: 'corridor', map_position_x: 50, map_position_y: 120, width: 370, height: 40, is_exit: 0, is_assembly_point: 0 },
                { room_id: 12, floor_id: 2, room_code: 'B1-F2-ST2', room_name: 'บันไดหลัก ชั้น 2', room_type: 'staircase', map_position_x: 430, map_position_y: 40, width: 60, height: 120, is_exit: 0, is_assembly_point: 0 },
                { room_id: 13, floor_id: 3, room_code: 'B1-F3-R301', room_name: 'ห้องเรียน 301 (ม.3/1)', room_type: 'classroom', map_position_x: 50, map_position_y: 40, width: 110, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 14, floor_id: 3, room_code: 'B1-F3-R302', room_name: 'ห้องเรียน 302 (ม.3/2)', room_type: 'classroom', map_position_x: 170, map_position_y: 40, width: 110, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 15, floor_id: 3, room_code: 'B1-F3-CMP1', room_name: 'ห้องคอมพิวเตอร์และนวัตกรรม', room_type: 'lab', map_position_x: 290, map_position_y: 40, width: 130, height: 70, is_exit: 0, is_assembly_point: 0 },
                { room_id: 16, floor_id: 3, room_code: 'B1-F3-COR3', room_name: 'โถงทางเดิน ชั้น 3', room_type: 'corridor', map_position_x: 50, map_position_y: 120, width: 370, height: 40, is_exit: 0, is_assembly_point: 0 },
                { room_id: 17, floor_id: 3, room_code: 'B1-F3-ST3', room_name: 'บันไดหลัก ชั้น 3', room_type: 'staircase', map_position_x: 430, map_position_y: 40, width: 60, height: 120, is_exit: 0, is_assembly_point: 0 },
            ],
            incidents: [],
            incident_locations: [],
            user_responses: [],
            user_locations: [],
            notifications: [],
            sensors: [],
            activity_logs: [
                {
                    log_id: 1,
                    user_id: 1,
                    action: 'SYSTEM_INIT',
                    details: 'ระบบเริ่มต้นทำงาน: ติดตั้งฐานข้อมูลและผู้ใช้งานเบื้องต้นเรียบร้อย',
                    created_at: nowTimestamp(),
                },
            ],
            nextIds: {
                users: 9,
                rooms: 18,
                incidents: 1,
                responses: 1,
                locations: 1,
                notifications: 1,
                sensors: 1,
                logs: 2,
            },
        };
    }

    function loadDb() {
        const storage = getStorage();
        const raw = storage.getItem(DB_STORAGE_KEY);
        if (!raw) {
            const seed = createSeedDb();
            storage.setItem(DB_STORAGE_KEY, JSON.stringify(seed));
            return seed;
        }
        try {
            const parsed = JSON.parse(raw);
            if (!parsed || !Array.isArray(parsed.users) || !Array.isArray(parsed.roles)) {
                throw new Error('Invalid DB');
            }
            return parsed;
        } catch (e) {
            const seed = createSeedDb();
            storage.setItem(DB_STORAGE_KEY, JSON.stringify(seed));
            return seed;
        }
    }

    function saveDb(db) {
        getStorage().setItem(DB_STORAGE_KEY, JSON.stringify(db));
    }

    function loadSession() {
        const raw = getStorage().getItem(SESSION_STORAGE_KEY);
        if (!raw) return null;
        try {
            const parsed = JSON.parse(raw);
            return parsed && parsed.user_id ? parsed : null;
        } catch (e) {
            return null;
        }
    }

    function saveSession(session) {
        if (!session) {
            getStorage().removeItem(SESSION_STORAGE_KEY);
        } else {
            getStorage().setItem(SESSION_STORAGE_KEY, JSON.stringify(session));
        }
    }

    function appendLog(db, action, details, userId) {
        db.activity_logs.push({
            log_id: db.nextIds.logs++,
            user_id: userId || null,
            action,
            details,
            created_at: nowTimestamp(),
        });
    }

    function hydrateUser(db, userRow, session) {
        if (!userRow) return null;
        const role = db.roles.find((r) => Number(r.role_id) === Number(userRow.role_id));
        const roleName = role ? role.role_name : '';
        const permIds = (db.role_permissions && db.role_permissions[userRow.role_id]) || [];
        const permissions = db.permissions
            .filter((p) => permIds.includes(Number(p.permission_id)))
            .map((p) => p.permission_name);

        const activeRoleDisplay =
            session && session.role_display && Number(session.user_id) === Number(userRow.user_id)
                ? session.role_display
                : null;
        const displayName = activeRoleDisplay || userRow.full_name || roleName || userRow.username;
        const profileRole = activeRoleDisplay || roleName;

        return {
            ...userRow,
            role_name: roleName,
            profile_role: profileRole,
            display_name: displayName,
            permissions,
            hasRole: (roles) => (Array.isArray(roles) ? roles.includes(roleName) : roleName === roles),
            hasPermission: (perm) => permissions.includes(perm),
        };
    }

    function getCurrentUser() {
        const session = loadSession();
        if (!session) return null;
        const db = loadDb();
        const user = db.users.find((u) => Number(u.user_id) === Number(session.user_id));
        return hydrateUser(db, user, session);
    }

    function loginAsRole(roleKey) {
        const meta = QUICK_LOGIN_ROLES[roleKey];
        if (!meta) return { ok: false, error: 'ไม่พบบทบาทผู้ใช้งานที่เลือก' };

        const db = loadDb();
        let user =
            db.users.find((u) => u.username === meta.username && u.status === 'active') ||
            db.users.find((u) => Number(u.role_id) === meta.role_id && u.status === 'active') ||
            db.users.find((u) => Number(u.role_id) === meta.role_id);

        if (!user) {
            return { ok: false, error: 'ไม่พบบัญชีผู้ใช้สำหรับบทบาท ' + roleKey };
        }

        const session = { user_id: Number(user.user_id), role_display: roleKey };
        saveSession(session);
        appendLog(db, 'USER_LOGIN', `เข้าสู่ระบบแบบคลิกเดียว (${roleKey}) โดย: ${user.username}`, Number(user.user_id));
        saveDb(db);

        return { ok: true, user: hydrateUser(db, user, session) };
    }

    function loginWithCredentials(username, password) {
        const db = loadDb();
        const cleanUser = String(username || '').trim();
        const cleanPass = String(password || '');
        if (!cleanUser) return { ok: false, error: 'กรุณากรอกชื่อบัญชีผู้ใช้' };

        const user = db.users.find((u) => u.username === cleanUser && u.status === 'active');
        if (!user) return { ok: false, error: 'ไม่พบบัญชีผู้ใช้หรือบัญชีถูกระงับ' };

        const session = { user_id: Number(user.user_id), role_display: null };
        saveSession(session);
        appendLog(db, 'USER_LOGIN', `เข้าสู่ระบบโดย: ${user.username}`, Number(user.user_id));
        saveDb(db);
        return { ok: true, user: hydrateUser(db, user, session) };
    }

    function logout() {
        const current = getCurrentUser();
        if (current) {
            const db = loadDb();
            appendLog(db, 'USER_LOGOUT', 'ออกจากระบบ', Number(current.user_id));
            saveDb(db);
        }
        saveSession(null);
    }

    function isValidMapCode(code) {
        return /^1[1-4][1-5]$/.test(String(code || '').trim());
    }

    function resolveLocationCode(db, locationCode) {
        const m = /^1([1-4])([1-5])$/.exec(String(locationCode || '').trim());
        if (!m) return null;

        const selectedFloor = Number(m[1]);
        const selectedRoomIndex = Number(m[2]) - 1;
        const floor = db.floors.find((f) => Number(f.building_id) === 1 && Number(f.floor_number) === selectedFloor);
        const floorId = floor ? Number(floor.floor_id) : 1;

        const exactRoom = db.rooms.find((r) => Number(r.floor_id) === floorId && r.room_code === locationCode);
        let roomId = 1;
        let roomName = `ห้อง ${m[2]}`;

        if (exactRoom) {
            roomId = Number(exactRoom.room_id);
            roomName = exactRoom.room_name;
        } else {
            const floorRooms = db.rooms
                .filter((r) => Number(r.floor_id) === floorId)
                .sort((a, b) => Number(a.room_id) - Number(b.room_id));
            if (floorRooms.length > 0) {
                const picked = floorRooms[Math.min(selectedRoomIndex, floorRooms.length - 1)];
                roomId = Number(picked.room_id);
                roomName = picked.room_name;
            }
        }

        return {
            building_id: 1,
            floor_id: floorId,
            room_id: roomId,
            specific_location: `รหัส ${locationCode} (อาคาร 1 ชั้น ${selectedFloor} ${roomName})`,
        };
    }

    function hydrateIncident(db, inc) {
        if (!inc) return null;
        const b = db.buildings.find((x) => Number(x.building_id) === Number(inc.building_id)) || {};
        const f = db.floors.find((x) => Number(x.floor_id) === Number(inc.floor_id)) || {};
        const r = db.rooms.find((x) => Number(x.room_id) === Number(inc.room_id)) || {};
        const u = db.users.find((x) => Number(x.user_id) === Number(inc.announced_by)) || {};
        return {
            ...inc,
            building_name: b.building_name || 'อาคารเรียน 1',
            floor_name: f.floor_name || '',
            floor_number: f.floor_number || 1,
            room_name: r.room_name || null,
            room_code: r.room_code || null,
            announcer_name: u.full_name || 'ระบบ',
        };
    }

    function getActiveIncidents() {
        const db = loadDb();
        return db.incidents
            .filter((i) => i.status === 'active')
            .sort((a, b) => Number(b.incident_id) - Number(a.incident_id))
            .map((i) => hydrateIncident(db, i));
    }

    function getActiveIncident() {
        const list = getActiveIncidents();
        return list.length > 0 ? list[0] : null;
    }

    function getAllIncidents(limit = 50) {
        const db = loadDb();
        return db.incidents
            .slice()
            .sort((a, b) => Number(b.incident_id) - Number(a.incident_id))
            .slice(0, limit)
            .map((i) => hydrateIncident(db, i));
    }

    function getIncidentById(incidentId) {
        const db = loadDb();
        const inc = db.incidents.find((i) => Number(i.incident_id) === Number(incidentId));
        return hydrateIncident(db, inc);
    }

    function broadcastIncident(db, incidentId, type, description) {
        const title = 'แจ้งเตือนเหตุฉุกเฉิน: ' + (NOTIF_TYPE_THAI[type] || 'เหตุฉุกเฉิน');
        const message = 'มีประกาศเหตุการณ์ฉุกเฉิน กรุณาเข้าสู่ระบบเพื่อยืนยันตำแหน่งและปฏิบัติตามแนวทางความปลอดภัย: ' + (description || '');
        const sentAt = nowTimestamp();
        db.users
            .filter((u) => u.status === 'active')
            .forEach((u) => {
                db.notifications.push({
                    notification_id: db.nextIds.notifications++,
                    incident_id: incidentId,
                    user_id: Number(u.user_id),
                    title,
                    message,
                    channel: 'web',
                    status: 'sent',
                    sent_at: sentAt,
                    read_at: null,
                });
                db.notifications.push({
                    notification_id: db.nextIds.notifications++,
                    incident_id: incidentId,
                    user_id: Number(u.user_id),
                    title,
                    message,
                    channel: 'push',
                    status: 'sent',
                    sent_at: sentAt,
                    read_at: null,
                });
                if (u.line_id) {
                    db.notifications.push({
                        notification_id: db.nextIds.notifications++,
                        incident_id: incidentId,
                        user_id: Number(u.user_id),
                        title,
                        message: `[LINE ALERT] ${title} - ${message}`,
                        channel: 'line',
                        status: 'sent',
                        sent_at: sentAt,
                        read_at: null,
                    });
                }
            });
    }

    function broadcastIncidentStatus(db, incidentId, status) {
        const inc = db.incidents.find((i) => Number(i.incident_id) === Number(incidentId));
        const code = inc ? inc.incident_code : `INC-${incidentId}`;
        const typeName = inc ? (NOTIF_TYPE_THAI[inc.incident_type] || 'เหตุฉุกเฉิน') : 'เหตุฉุกเฉิน';
        const remainingActive = db.incidents.filter((i) => i.status === 'active').length;

        let title;
        let message;
        if (status === 'resolved') {
            if (remainingActive > 0) {
                title = `ยุติเหตุการณ์บางจุด (${code}): ${typeName}`;
                message = `เหตุการณ์รหัส ${code} (${typeName}) ยุติแล้ว แต่ยังมีเหตุการณ์ฉุกเฉินอื่นที่กำลังดำเนินการอยู่ (${remainingActive} เหตุการณ์) กรุณายังคงปฏิบัติตามมาตรการความปลอดภัย`;
            } else {
                title = `สถานการณ์คลี่คลาย / ยุติเหตุการณ์: ${typeName}`;
                message = `เหตุการณ์รหัส ${code} (${typeName}) คลี่คลายและยุติแล้ว สามารถกลับเข้าสู่สภาวะปกติได้`;
            }
        } else {
            title = `อัปเดตเหตุการณ์ (ควบคุมสถานการณ์ได้แล้ว): ${typeName}`;
            message = `เหตุการณ์รหัส ${code} (${typeName}) อยู่ภายใต้การควบคุมของเจ้าหน้าที่แล้ว กรุณาติดตามประกาศต่อไป`;
        }

        const sentAt = nowTimestamp();
        db.users
            .filter((u) => u.status === 'active')
            .forEach((u) => {
                db.notifications.push({
                    notification_id: db.nextIds.notifications++,
                    incident_id: incidentId,
                    user_id: Number(u.user_id),
                    title,
                    message,
                    channel: 'web',
                    status: 'sent',
                    sent_at: sentAt,
                    read_at: null,
                });
            });
    }

    function createIncident({ incident_type, severity, location_code, description }) {
        const current = getCurrentUser();
        if (!current) return { ok: false, error: 'กรุณาเข้าสู่ระบบก่อนดำเนินการ' };

        const code = String(location_code || '').trim();
        if (!isValidMapCode(code)) {
            return { ok: false, error: 'รหัสห้องไม่ถูกต้อง กรุณากรอกรหัส 3 หลัก (111–145)' };
        }
        const desc = String(description || '').trim();
        if (!desc) {
            return { ok: false, error: 'กรุณาระบุรายละเอียดเหตุการณ์' };
        }

        const db = loadDb();
        const resolved = resolveLocationCode(db, code);
        const nowMs = Date.now();
        const fiveMinMs = 5 * 60 * 1000;

        const existing = db.incidents
            .filter((i) => {
                if (i.status !== 'active') return false;
                if (i.incident_type !== incident_type) return false;
                if (Number(i.building_id) !== resolved.building_id) return false;
                if (Number(i.floor_id) !== resolved.floor_id) return false;
                if (Number(i.room_id) !== resolved.room_id) return false;
                const ts = Date.parse(String(i.announced_at).replace(' ', 'T'));
                return !Number.isNaN(ts) && nowMs - ts <= fiveMinMs;
            })
            .sort((a, b) => Number(b.incident_id) - Number(a.incident_id))[0];

        if (existing) {
            existing.report_count = Number(existing.report_count || 1) + 1;
            appendLog(
                db,
                'INCIDENT_CLUSTERED',
                `รวมรายงานซ้ำเข้ากับเหตุการณ์ [${existing.incident_code}] (รายงานซ้ำ ${existing.report_count} คน)`,
                Number(current.user_id)
            );
            saveDb(db);
            return {
                ok: true,
                incident_id: Number(existing.incident_id),
                incident_code: existing.incident_code,
                clustered: true,
                report_count: existing.report_count,
                message: `รวมรายงานเข้ากับเหตุการณ์เดิม [${existing.incident_code}] แล้ว (มีผู้รายงานซ้ำ ${existing.report_count} คน)`,
            };
        }

        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        const hex = Math.floor(Math.random() * 0xffff)
            .toString(16)
            .toUpperCase()
            .padStart(4, '0');
        const incidentCode = `INC-${d.getFullYear()}${pad(d.getMonth() + 1)}${pad(d.getDate())}-${hex}`;
        const incidentId = db.nextIds.incidents++;

        db.incidents.push({
            incident_id: incidentId,
            incident_code: incidentCode,
            incident_type: incident_type || 'general_emergency',
            severity: severity || 'urgent',
            building_id: resolved.building_id,
            floor_id: resolved.floor_id,
            room_id: resolved.room_id,
            specific_location: resolved.specific_location,
            description: desc.slice(0, 1000),
            status: 'active',
            announced_by: Number(current.user_id),
            announced_at: nowTimestamp(),
            resolved_at: null,
            report_count: 1,
        });

        const analysis = getEngine().evaluateSafetyGraph(db, incidentId, null);
        const zones = analysis.zones || {};
        Object.keys(zones).forEach((rid) => {
            db.incident_locations.push({
                incident_id: incidentId,
                room_id: Number(rid),
                map_x: 0,
                map_y: 0,
                zone_status: zones[rid],
            });
        });

        broadcastIncident(db, incidentId, incident_type || 'general_emergency', desc);
        appendLog(db, 'INCIDENT_ANNOUNCED', `ประกาศเหตุฉุกเฉิน [${incidentCode}] ประเภท: ${incident_type}`, Number(current.user_id));
        saveDb(db);

        return {
            ok: true,
            incident_id: incidentId,
            incident_code: incidentCode,
            clustered: false,
            report_count: 1,
            message: `รายงานเหตุการณ์สำเร็จเรียบร้อย รหัสเหตุการณ์: ${incidentCode} ระบบได้บันทึกเข้าสู่การจัดการความปลอดภัยแล้ว`,
        };
    }

    function updateIncidentStatus(incidentId, status) {
        const current = getCurrentUser();
        if (!current || !current.hasRole(['admin', 'super_admin'])) {
            return { ok: false, error: 'คุณไม่มีสิทธิ์ดำเนินการนี้' };
        }
        if (!['active', 'contained', 'resolved'].includes(status)) {
            return { ok: false, error: 'สถานะไม่ถูกต้อง' };
        }

        const db = loadDb();
        const inc = db.incidents.find((i) => Number(i.incident_id) === Number(incidentId));
        if (!inc) return { ok: false, error: 'ไม่พบเหตุการณ์ที่เลือก' };

        inc.status = status;
        if (status === 'resolved') inc.resolved_at = nowTimestamp();

        appendLog(db, 'INCIDENT_STATUS_CHANGE', `อัปเดตสถานะเหตุการณ์ ID: ${incidentId} เป็น ${status}`, Number(current.user_id));
        if (status === 'contained' || status === 'resolved') {
            broadcastIncidentStatus(db, Number(incidentId), status);
        }
        saveDb(db);
        return { ok: true, message: `อัปเดตสถานะเหตุการณ์เป็น '${status}' เรียบร้อยแล้ว` };
    }

    function notifySosAlert(db, incidentId, userId, roomId, helpDetails) {
        const u = db.users.find((x) => Number(x.user_id) === Number(userId));
        const r = db.rooms.find((x) => Number(x.room_id) === Number(roomId));
        const userName = u ? u.full_name : `ผู้ใช้ ID ${userId}`;
        const roomName = r ? r.room_name : `ห้อง ID ${roomId}`;
        const title = `แจ้งเตือนขอความช่วยเหลือด่วน (SOS): ${userName}`;
        const detail = helpDetails || 'ต้องการความช่วยเหลือฉุกเฉิน (SOS)';
        const message = `${userName} ขอความช่วยเหลือด่วนที่ ${roomName} — รายละเอียด: ${detail}`;
        const sentAt = nowTimestamp();

        db.users
            .filter((x) => [1, 2, 3].includes(Number(x.role_id)) && x.status === 'active')
            .forEach((resp) => {
                db.notifications.push({
                    notification_id: db.nextIds.notifications++,
                    incident_id: incidentId,
                    user_id: Number(resp.user_id),
                    title,
                    message,
                    channel: 'web',
                    status: 'sent',
                    sent_at: sentAt,
                    read_at: null,
                });
                db.notifications.push({
                    notification_id: db.nextIds.notifications++,
                    incident_id: incidentId,
                    user_id: Number(resp.user_id),
                    title,
                    message,
                    channel: 'push',
                    status: 'sent',
                    sent_at: sentAt,
                    read_at: null,
                });
            });
    }

    function confirmLocation({ submit_action, location_code, help_details, location_note, latitude, longitude }) {
        const current = getCurrentUser();
        if (!current) return { ok: false, error: 'กรุณาเข้าสู่ระบบก่อนดำเนินการ' };

        const active = getActiveIncident();
        if (!active) {
            return { ok: false, error: 'ขณะนี้ไม่มีเหตุการณ์ฉุกเฉินที่เปิดรับการยืนยันตำแหน่ง' };
        }

        const isOffCampus = submit_action === 'evacuated_off_campus';
        const code = String(location_code || '').trim();
        const db = loadDb();

        let buildingId = null;
        let floorId = null;
        let roomId = null;
        let status = 'in_selected_area';
        let needsHelp = false;
        let helpText = '';
        const note = String(location_note || '').trim().slice(0, 255);
        const lat = latitude !== '' && latitude !== null && latitude !== undefined && !Number.isNaN(Number(latitude)) ? Number(latitude) : null;
        const lon = longitude !== '' && longitude !== null && longitude !== undefined && !Number.isNaN(Number(longitude)) ? Number(longitude) : null;

        if (isOffCampus) {
            status = 'evacuated_off_campus';
        } else {
            if (!isValidMapCode(code)) {
                return { ok: false, error: 'รหัสห้องไม่ถูกต้อง กรุณากรอกรหัส 3 หลักที่มีในแผนผัง (111–145)' };
            }
            const resolved = resolveLocationCode(db, code);
            buildingId = resolved.building_id;
            floorId = resolved.floor_id;
            roomId = resolved.room_id;

            if (submit_action === 'sos') {
                status = 'needs_help';
                needsHelp = true;
                helpText = String(help_details || '').trim() || 'ต้องการความช่วยเหลือฉุกเฉิน (SOS)';
            } else {
                status = 'in_selected_area';
            }
        }

        const incidentId = Number(active.incident_id);
        const userId = Number(current.user_id);
        const updatedAt = nowTimestamp();

        const existingResp = db.user_responses.find(
            (ur) => Number(ur.incident_id) === incidentId && Number(ur.user_id) === userId
        );

        if (existingResp) {
            existingResp.status = status;
            existingResp.needs_help = needsHelp ? 1 : 0;
            existingResp.help_details = helpText;
            existingResp.updated_at = updatedAt;

            const existingLoc = db.user_locations.find((ul) => Number(ul.response_id) === Number(existingResp.response_id));
            if (existingLoc) {
                existingLoc.building_id = buildingId;
                existingLoc.floor_id = floorId;
                existingLoc.room_id = roomId;
                existingLoc.location_note = note || null;
                existingLoc.latitude = lat;
                existingLoc.longitude = lon;
            }
        } else {
            const responseId = db.nextIds.responses++;
            db.user_responses.push({
                response_id: responseId,
                incident_id: incidentId,
                user_id: userId,
                status,
                needs_help: needsHelp ? 1 : 0,
                help_details: helpText,
                updated_at: updatedAt,
            });
            db.user_locations.push({
                location_id: db.nextIds.locations++,
                response_id: responseId,
                user_id: userId,
                incident_id: incidentId,
                building_id: buildingId,
                floor_id: floorId,
                room_id: roomId,
                location_note: note || null,
                latitude: lat,
                longitude: lon,
            });
        }

        const locLabel = isOffCampus ? 'OUTSIDE (อพยพออกนอกพื้นที่)' : `ห้อง ID ${roomId}`;
        appendLog(db, 'LOCATION_CONFIRMED', `ผู้ใช้ ID ${userId} ยืนยันตำแหน่งที่ ${locLabel} (สถานะ: ${status})`, userId);

        if (needsHelp) {
            notifySosAlert(db, incidentId, userId, roomId || 0, helpText);
        }

        saveDb(db);

        const message = needsHelp
            ? 'ส่งสัญญาณขอความช่วยเหลือ (SOS) ไปยังศูนย์ความปลอดภัยและหน่วยกู้ภัยแล้ว'
            : isOffCampus
                ? 'บันทึกสถานะอพยพออกนอกพื้นที่โรงเรียนแล้ว (ปลอดภัย)'
                : 'บันทึกการยืนยันว่าท่านปลอดภัยเรียบร้อยแล้ว';

        return { ok: true, message };
    }

    function updateSafetyStatus(action, sosDetails) {
        const current = getCurrentUser();
        if (!current) return { ok: false, error: 'กรุณาเข้าสู่ระบบก่อนดำเนินการ' };
        const active = getActiveIncident();
        if (!active) return { ok: false, error: 'ไม่มีเหตุการณ์ฉุกเฉินที่กำลังดำเนินการ' };

        const existing = getUserLocationForIncident(Number(active.incident_id), Number(current.user_id));
        const roomId = existing && existing.room_id ? Number(existing.room_id) : 1;
        const db = loadDb();
        const r = db.rooms.find((x) => Number(x.room_id) === roomId);
        const f = r ? db.floors.find((x) => Number(x.floor_id) === Number(r.floor_id)) : null;
        const code = r && /^1[1-4][1-5]$/.test(r.room_code) ? r.room_code : `1${f ? f.floor_number : 1}1`;

        if (action === 'trigger_sos') {
            return confirmLocation({
                submit_action: 'sos',
                location_code: code,
                help_details: String(sosDetails || '').trim() || 'ขอความช่วยเหลือฉุกเฉินเร่งด่วน (SOS Triggered)',
            });
        }
        if (action === 'mark_safe') {
            return confirmLocation({
                submit_action: 'safe',
                location_code: code,
            });
        }
        return { ok: false, error: 'คำสั่งไม่ถูกต้อง' };
    }

    function getUserLocationForIncident(incidentId, userId) {
        const db = loadDb();
        const ur = db.user_responses.find(
            (x) => Number(x.incident_id) === Number(incidentId) && Number(x.user_id) === Number(userId)
        );
        if (!ur) return null;
        const ul = db.user_locations.find((x) => Number(x.response_id) === Number(ur.response_id)) || {};
        const b = db.buildings.find((x) => Number(x.building_id) === Number(ul.building_id)) || {};
        const f = db.floors.find((x) => Number(x.floor_id) === Number(ul.floor_id)) || {};
        const r = db.rooms.find((x) => Number(x.room_id) === Number(ul.room_id)) || {};

        return {
            ...ur,
            building_id: ul.building_id || null,
            floor_id: ul.floor_id || null,
            room_id: ul.room_id || null,
            location_note: ul.location_note || null,
            latitude: ul.latitude ?? null,
            longitude: ul.longitude ?? null,
            building_name: b.building_name || null,
            floor_name: f.floor_name || null,
            floor_number: f.floor_number || null,
            room_name: r.room_name || null,
            room_code: r.room_code || null,
        };
    }

    function getAllConfirmedUsers(incidentId) {
        const db = loadDb();
        return db.user_responses
            .filter((ur) => Number(ur.incident_id) === Number(incidentId))
            .map((ur) => {
                const u = db.users.find((x) => Number(x.user_id) === Number(ur.user_id)) || {};
                const ul = db.user_locations.find((x) => Number(x.response_id) === Number(ur.response_id)) || {};
                const b = db.buildings.find((x) => Number(x.building_id) === Number(ul.building_id)) || {};
                const f = db.floors.find((x) => Number(x.floor_id) === Number(ul.floor_id)) || {};
                const r = db.rooms.find((x) => Number(x.room_id) === Number(ul.room_id)) || {};
                return {
                    user_id: Number(u.user_id),
                    full_name: u.full_name || '',
                    class_dept: u.class_dept || '',
                    phone: u.phone || '',
                    status: ur.status,
                    needs_help: Number(ur.needs_help || 0),
                    help_details: ur.help_details || '',
                    updated_at: ur.updated_at || '',
                    room_id: ul.room_id || null,
                    location_note: ul.location_note || null,
                    building_name: b.building_name || null,
                    floor_number: f.floor_number || null,
                    room_name: r.room_name || null,
                    room_code: r.room_code || null,
                };
            })
            .sort((a, b) => Number(b.needs_help) - Number(a.needs_help));
    }

    function getUnconfirmedUsers(incidentId) {
        const db = loadDb();
        const confirmedIds = new Set(
            db.user_responses
                .filter((ur) => Number(ur.incident_id) === Number(incidentId))
                .map((ur) => Number(ur.user_id))
        );
        return db.users
            .filter((u) => Number(u.role_id) === 4 && u.status === 'active' && !confirmedIds.has(Number(u.user_id)))
            .map((u) => ({ user_id: u.user_id, full_name: u.full_name, class_dept: u.class_dept, phone: u.phone }));
    }

    function getSummaryMetrics(incidentId) {
        const db = loadDb();
        const totalUsers = db.users.filter((u) => Number(u.role_id) === 4 && u.status === 'active').length;
        const responses = db.user_responses.filter((ur) => Number(ur.incident_id) === Number(incidentId));
        const confirmed = responses.length;
        const needHelp = responses.filter((r) => Number(r.needs_help) === 1).length;
        const moving = responses.filter((r) => r.status === 'moving').length;
        const assembly = responses.filter((r) => r.status === 'at_assembly_point').length;
        const inArea = responses.filter((r) => r.status === 'in_selected_area').length;
        const offCampus = responses.filter((r) => r.status === 'evacuated_off_campus').length;

        return {
            total_users: totalUsers,
            confirmed_users: confirmed,
            unconfirmed_users: Math.max(0, totalUsers - confirmed),
            need_help_count: needHelp,
            moving_count: moving,
            assembly_count: assembly,
            in_area_count: inArea,
            evacuated_off_campus_count: offCampus,
            confirmation_rate: totalUsers > 0 ? Math.round((confirmed / totalUsers) * 10000) / 100 : 0.0,
        };
    }

    function getUserNotifications(userId) {
        const db = loadDb();
        return db.notifications
            .filter((n) => Number(n.user_id) === Number(userId))
            .slice()
            .sort((a, b) => Number(b.notification_id) - Number(a.notification_id));
    }

    function markNotificationRead(notificationId) {
        const current = getCurrentUser();
        if (!current) return false;
        const db = loadDb();
        const n = db.notifications.find(
            (x) => Number(x.notification_id) === Number(notificationId) && Number(x.user_id) === Number(current.user_id)
        );
        if (!n) return false;
        n.status = 'read';
        n.read_at = nowTimestamp();
        saveDb(db);
        return true;
    }

    function markAllNotificationsRead() {
        const current = getCurrentUser();
        if (!current) return 0;
        const db = loadDb();
        let count = 0;
        const readAt = nowTimestamp();
        db.notifications.forEach((n) => {
            if (Number(n.user_id) === Number(current.user_id) && n.status !== 'read') {
                n.status = 'read';
                n.read_at = readAt;
                count++;
            }
        });
        saveDb(db);
        return count;
    }

    function getMapData(floorNum) {
        const current = getCurrentUser();
        const db = loadDb();
        const active = getActiveIncident();
        const incidentId = active ? Number(active.incident_id) : null;
        const userLoc = incidentId && current ? getUserLocationForIncident(incidentId, Number(current.user_id)) : null;
        const userRoomId = userLoc && userLoc.room_id ? Number(userLoc.room_id) : null;

        const floor = db.floors.find((f) => Number(f.building_id) === 1 && Number(f.floor_number) === Number(floorNum));
        const floorId = floor ? Number(floor.floor_id) : -1;
        const rooms = db.rooms
            .filter((r) => Number(r.floor_id) === floorId)
            .sort((a, b) => Number(a.room_id) - Number(b.room_id))
            .map((r) => ({ ...r, floor_number: Number(floorNum) }));

        const risk = getEngine().evaluateSafetyGraph(db, incidentId, userRoomId);

        const occupants = [];
        if (current && current.hasRole(['admin', 'super_admin', 'staff']) && incidentId) {
            getAllConfirmedUsers(incidentId).forEach((u) => {
                if (u.room_id && Number(u.floor_number) === Number(floorNum)) {
                    occupants.push({
                        user_id: u.user_id,
                        full_name: u.full_name,
                        room_id: u.room_id,
                        status: u.status,
                        needs_help: Boolean(u.needs_help),
                    });
                }
            });
        }

        return {
            status: 'success',
            floor_number: Number(floorNum),
            rooms,
            zones: risk.zones || {},
            safe_path: risk.safe_path || [],
            path_distance: risk.path_distance || 0,
            user_current_room: userRoomId,
            occupants,
            sensor_statuses: risk.sensor_statuses || {},
            compromised_blind_spots: risk.compromised_blind_spots || [],
            engine: risk.engine_used || 'js_spatial_risk_v2',
        };
    }

    function setSensorStatus(roomIdOrCode, deviceStatus, faultNote = '') {
        const current = getCurrentUser();
        if (!current || !current.hasRole(['staff', 'admin', 'super_admin'])) {
            return { ok: false, error: 'คุณไม่มีสิทธิ์อัปเดตสถานะเซนเซอร์' };
        }
        if (!['online', 'fault'].includes(deviceStatus)) {
            return { ok: false, error: 'สถานะเซนเซอร์ไม่ถูกต้อง' };
        }

        const db = loadDb();
        let roomId = Number(roomIdOrCode);
        if (isValidMapCode(String(roomIdOrCode))) {
            const resolved = resolveLocationCode(db, String(roomIdOrCode));
            roomId = resolved ? resolved.room_id : 0;
        }
        if (!roomId || roomId <= 0) {
            return { ok: false, error: 'ไม่พบข้อมูลห้องที่ระบุ' };
        }

        const now = utcTimestamp();
        const dev = `ESP32-R${roomId}`;
        let sensor = db.sensors.find((s) => Number(s.room_id) === roomId);
        const cleanNote = String(faultNote || '').trim();

        if (deviceStatus === 'fault') {
            const noteText = cleanNote || 'แจ้งซ่อมบำรุงโดยเจ้าหน้าที่';
            if (sensor) {
                sensor.device_status = 'fault';
                sensor.fault_note = noteText;
                sensor.updated_at = now;
            } else {
                db.sensors.push({
                    sensor_id: db.nextIds.sensors++,
                    room_id: roomId,
                    device_id: dev,
                    device_status: 'fault',
                    last_seen_at: now,
                    fault_note: noteText,
                    offline_notified_at: now,
                    updated_at: now,
                });
            }

            const roomObj = db.rooms.find((r) => Number(r.room_id) === roomId);
            const roomLabel = roomObj ? `${roomObj.room_code} (${roomObj.room_name})` : `ห้อง ID ${roomId}`;
            const title = `[Maintenance] แจ้งเตือนซ่อมบำรุงเซนเซอร์: ห้อง ${roomLabel} (ขัดข้อง (FAULT))`;
            const msg = `[ซ่อมบำรุง / ไม่ใช่เหตุฉุกเฉิน] ${noteText} — กรุณาตรวจสอบพื้นที่ด้วยตนเองเนื่องจากระบบตรวจจับอัตโนมัติไม่ทำงาน`;
            const sentAt = nowTimestamp();
            db.users
                .filter((u) => [1, 2, 3].includes(Number(u.role_id)) && u.status === 'active')
                .forEach((resp) => {
                    db.notifications.push({
                        notification_id: db.nextIds.notifications++,
                        incident_id: null,
                        user_id: Number(resp.user_id),
                        title,
                        message: msg,
                        channel: 'maintenance',
                        status: 'sent',
                        sent_at: sentAt,
                        read_at: null,
                    });
                });
            appendLog(db, 'SENSOR_FAULT_REPORTED', `แจ้งเซนเซอร์ขัดข้อง ห้อง ID ${roomId}: ${noteText}`, Number(current.user_id));
            saveDb(db);
            return { ok: true, message: 'บันทึกสถานะเซนเซอร์ขัดข้อง (FAULT) และแจ้งเตือนซ่อมบำรุงแล้ว' };
        }

        if (sensor) {
            sensor.device_status = 'online';
            sensor.last_seen_at = now;
            sensor.fault_note = null;
            sensor.offline_notified_at = null;
            sensor.updated_at = now;
        } else {
            db.sensors.push({
                sensor_id: db.nextIds.sensors++,
                room_id: roomId,
                device_id: dev,
                device_status: 'online',
                last_seen_at: now,
                fault_note: null,
                offline_notified_at: null,
                updated_at: now,
            });
        }
        appendLog(db, 'SENSOR_RECOVERED', `รีเซ็ตสถานะเซนเซอร์กลับเป็นปกติ ห้อง ID ${roomId}`, Number(current.user_id));
        saveDb(db);
        return { ok: true, message: 'รีเซ็ตสถานะเซนเซอร์กลับเป็นปกติ (ONLINE) เรียบร้อยแล้ว' };
    }

    function getSimulatedMapCatalog() {
        const db = loadDb();
        const floorByNum = {};
        db.floors.forEach((f) => {
            if (Number(f.building_id) === 1) floorByNum[Number(f.floor_number)] = f;
        });

        const roomsByCode = {};
        db.rooms.forEach((r) => {
            if (isValidMapCode(r.room_code)) roomsByCode[r.room_code] = r;
        });

        const catalog = [];
        for (let fl = 1; fl <= 4; fl++) {
            const floorRow = floorByNum[fl];
            const floorId = floorRow ? Number(floorRow.floor_id) : fl;
            const floorName = floorRow ? floorRow.floor_name : `ชั้น ${fl}`;
            for (let rm = 1; rm <= 5; rm++) {
                const code = `1${fl}${rm}`;
                const existing = roomsByCode[code] || null;
                catalog.push({
                    room_code: code,
                    building_id: 1,
                    floor_id: floorId,
                    floor_number: fl,
                    floor_name: floorName,
                    room_number: rm,
                    room_id: existing ? Number(existing.room_id) : null,
                    room_name: existing ? existing.room_name : `ห้อง ${code} (อาคาร 1 ชั้น ${fl})`,
                    room_type: existing ? existing.room_type : 'classroom',
                    is_exit: existing ? Number(existing.is_exit) : 0,
                    is_assembly_point: existing ? Number(existing.is_assembly_point) : 0,
                    configured: existing !== null,
                });
            }
        }
        return catalog;
    }

    function upsertRoom({ floor_id, room_code, room_name, room_type, is_exit, is_assembly }) {
        const current = getCurrentUser();
        if (!current || !current.hasRole(['admin', 'super_admin'])) {
            return { ok: false, error: 'คุณไม่มีสิทธิ์จัดการอาคารและห้อง' };
        }
        const code = String(room_code || '').trim().toUpperCase();
        const name = String(room_name || '').trim();
        if (!isValidMapCode(code) || !name) {
            return { ok: false, error: 'กรุณาระบุรหัสห้อง 111–145 และชื่อห้องให้ครบถ้วน' };
        }

        const db = loadDb();
        const floor = db.floors.find(
            (f) => Number(f.floor_id) === Number(floor_id) && Number(f.building_id) === 1
        );
        if (!floor) return { ok: false, error: 'กรุณาเลือกชั้นที่มีอยู่บนแผนที่จำลองเท่านั้น (ชั้น 1–4)' };
        if (Number(code[1]) !== Number(floor.floor_number)) {
            return { ok: false, error: `รหัสห้อง ${code} ไม่ตรงกับชั้น ${floor.floor_number} บนแผนที่จำลอง` };
        }

        const existing = db.rooms.find((r) => r.room_code === code);
        if (existing) {
            existing.floor_id = Number(floor_id);
            existing.room_name = name;
            existing.room_type = room_type || 'classroom';
            existing.is_exit = is_exit ? 1 : 0;
            existing.is_assembly_point = is_assembly ? 1 : 0;
            appendLog(db, 'ROOM_UPDATED', `อัปเดตห้องแผนที่จำลอง [${code}] ${name} บนชั้น ${floor.floor_number}`, Number(current.user_id));
            saveDb(db);
            return { ok: true, message: `อัปเดตข้อมูลห้อง '${name}' (รหัส ${code}) เรียบร้อยแล้ว` };
        }

        db.rooms.push({
            room_id: db.nextIds.rooms++,
            floor_id: Number(floor_id),
            room_code: code,
            room_name: name,
            room_type: room_type || 'classroom',
            map_position_x: 50,
            map_position_y: 40,
            width: 110,
            height: 70,
            is_exit: is_exit ? 1 : 0,
            is_assembly_point: is_assembly ? 1 : 0,
        });
        appendLog(db, 'ROOM_CREATED', `เพิ่มห้องแผนที่จำลอง [${code}] ${name} บนชั้น ${floor.floor_number}`, Number(current.user_id));
        saveDb(db);
        return { ok: true, message: `บันทึกห้อง '${name}' (รหัส ${code}) เรียบร้อยแล้ว` };
    }

    function createUser({ username, full_name, password, role_id, class_dept, phone, line_id }) {
        const current = getCurrentUser();
        if (!current || !current.hasRole(['admin', 'super_admin'])) {
            return { ok: false, error: 'คุณไม่มีสิทธิ์สร้างบัญชีผู้ใช้งาน' };
        }
        const uname = String(username || '').trim();
        const fname = String(full_name || '').trim();
        const rid = Number(role_id);
        if (!uname || !fname || ![1, 2, 3, 4].includes(rid)) {
            return { ok: false, error: 'กรุณากรอกข้อมูลบัญชีผู้ใช้งานให้ครบถ้วน' };
        }
        if (rid === 1 && !current.hasRole('super_admin')) {
            return { ok: false, error: 'คุณไม่มีสิทธิ์สร้างบัญชีระดับ Super Admin' };
        }

        const db = loadDb();
        if (db.users.some((u) => u.username.toLowerCase() === uname.toLowerCase())) {
            return { ok: false, error: `ชื่อบัญชี '${uname}' มีอยู่ในระบบแล้ว` };
        }

        const newId = db.nextIds.users++;
        db.users.push({
            user_id: newId,
            username: uname,
            full_name: fname,
            role_id: rid,
            class_dept: String(class_dept || '').trim(),
            phone: String(phone || '').trim(),
            line_id: String(line_id || '').trim(),
            status: 'active',
        });
        appendLog(db, 'USER_CREATED', `สร้างบัญชีผู้ใช้ใหม่ [${uname}] ID: ${newId}`, Number(current.user_id));
        saveDb(db);
        return { ok: true, message: `สร้างบัญชีผู้ใช้ '${uname}' สำเร็จเรียบร้อย` };
    }

    function toggleUserStatus(targetUserId, newStatus) {
        const current = getCurrentUser();
        if (!current || !current.hasRole(['admin', 'super_admin'])) {
            return { ok: false, error: 'คุณไม่มีสิทธิ์เปลี่ยนสถานะผู้ใช้' };
        }
        if (Number(targetUserId) === Number(current.user_id)) {
            return { ok: false, error: 'ไม่สามารถระงับบัญชีของตนเองได้' };
        }

        const db = loadDb();
        const target = db.users.find((u) => Number(u.user_id) === Number(targetUserId));
        if (!target) return { ok: false, error: 'ไม่พบบัญชีผู้ใช้งาน' };

        target.status = newStatus === 'active' ? 'active' : 'suspended';
        appendLog(db, 'USER_STATUS_CHANGE', `เปลี่ยนสถานะผู้ใช้ ID ${targetUserId} เป็น ${target.status}`, Number(current.user_id));
        saveDb(db);
        return { ok: true, message: 'เปลี่ยนสถานะผู้ใช้งานสำเร็จ' };
    }

    function resetDemoData() {
        const seed = createSeedDb();
        saveDb(seed);
        const session = loadSession();
        if (session && session.role_display) {
            return loginAsRole(session.role_display);
        }
        saveSession(null);
        return { ok: true };
    }

    const exported = {
        QUICK_LOGIN_ROLES,
        TYPE_THAI_NAMES,
        loadDb,
        getCurrentUser,
        loginAsRole,
        loginWithCredentials,
        logout,
        isValidMapCode,
        getActiveIncidents,
        getActiveIncident,
        getAllIncidents,
        getIncidentById,
        createIncident,
        updateIncidentStatus,
        confirmLocation,
        updateSafetyStatus,
        getUserLocationForIncident,
        getAllConfirmedUsers,
        getUnconfirmedUsers,
        getSummaryMetrics,
        getUserNotifications,
        markNotificationRead,
        markAllNotificationsRead,
        getMapData,
        setSensorStatus,
        getSimulatedMapCatalog,
        upsertRoom,
        createUser,
        toggleUserStatus,
        resetDemoData,
    };

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = exported;
    } else {
        globalScope.SafetyStore = exported;
    }
})(typeof window !== 'undefined' ? window : globalThis);
