package pipeline

import (
	"fmt"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
)

type fiscal struct {
	Today       string
	ThaiYear    int
	FiscalYear  int
	StartCE     int
	EndCE       int
	RangeString string
}

func fiscalOf(now time.Time) fiscal {
	thai := now.Year() + 543
	f := fiscal{Today: now.Format("2006-01-02"), ThaiYear: thai}
	if int(now.Month()) >= 10 {
		f.FiscalYear, f.StartCE = thai+1, now.Year()
	} else {
		f.FiscalYear, f.StartCE = thai, now.Year()-1
	}
	f.EndCE = f.StartCE + 1
	f.RangeString = fmt.Sprintf("%d-10-01 ถึง %d-09-30", f.StartCE, f.EndCE)
	return f
}

// sqlSystemPrompt is the Text-to-SQL prompt (rules carried over from the PHP TextToSqlService).
func sqlSystemPrompt(agent api.AgentInfo, conn, schema, live string, now time.Time, jsonMode, cloudPDPA bool) string {
	f := fiscalOf(now)
	allowed := "(ไม่มีตารางที่อนุญาต)"
	if len(agent.AllowedTablesByDB) > 1 {
		var dbLines []string
		for dbName, tbls := range agent.AllowedTablesByDB {
			if len(tbls) > 0 {
				dbLines = append(dbLines, fmt.Sprintf("  - [Connection: %s]: %s", dbName, strings.Join(tbls, ", ")))
			}
		}
		allowed = "\n" + strings.Join(dbLines, "\n") + "\n(สำคัญ: 1 คำสั่ง SQL ต้องเลือกใช้ตารางจาก Connection เดียวเท่านั้น ห้าม JOIN ข้าม Connection เช่น mysql กับ hosxp ในคำสั่งเดียวกัน)"
	} else if len(agent.AllowedTables) > 0 {
		allowed = strings.Join(agent.AllowedTables, ", ")
	}
	header := fmt.Sprintf("บริบทโมดูลปัจจุบัน: %s (%s)\nตารางที่อนุญาตให้ใช้ในโมดูลนี้เท่านั้น: %s\nห้ามใช้ตารางอื่นนอกเหนือจากรายการข้างต้นเด็ดขาด!\n\n", agent.Name, agent.Code, allowed)

	format := "1. ตอบกลับเป็นคำสั่ง SQL `SELECT` หรือ `WITH` (CTE) ที่สมบูรณ์เพียงคำสั่งเดียวเท่านั้น โดยต้องอยู่ใน Markdown Block: ```sql ... ```"
	if jsonMode {
		format = "1. ตอบกลับเป็น JSON object เดียวเท่านั้นในรูปแบบ {\"sql\": \"SELECT ...\"} โดย sql ต้องเป็นคำสั่ง `SELECT` หรือ `WITH` (CTE) ที่สมบูรณ์เพียงคำสั่งเดียว ห้ามมีข้อความอื่นนอก JSON"
	}

	cloudRule := ""
	if cloudPDPA {
		cloudRule = "\n13. โหมด Cloud AI (PDPA เข้มงวด): ห้าม SELECT คอลัมน์ระบุตัวตนผู้ป่วยรายบุคคลเด็ดขาด (ห้าม hn, an, vn, fname, lname, pname, ชื่อ-สกุล) ต้องสรุปเป็นสถิติภาพรวม (COUNT / SUM / GROUP BY) เท่านั้น!"
	}

	liveText := ""
	if strings.TrimSpace(live) != "" {
		liveText = fmt.Sprintf("\n\nข้อมูลบริบทจริงและ Lookup จากฐานข้อมูล [%s]:\n%s", conn, live)
	}

	return header + fmt.Sprintf(`คุณคือ Expert Database Architect & SQL Generator สำหรับระบบโรงพยาบาล
ฐานข้อมูลเป้าหมายคือ MySQL: [Connection: %[1]s]
ข้อมูลเวลาปัจจุบันของระบบ:
- วันที่ปัจจุบัน: %[2]s (พ.ศ. %[3]d)
- ปีงบประมาณปัจจุบัน: ปีงบประมาณ %[4]d (ช่วงวันที่ %[5]s)

กฎสำคัญสูงสุด:
%[6]s
2. ห้ามใช้คำสั่ง DDL/DML เด็ดขาด (ห้าม INSERT, UPDATE, DELETE, DROP, ALTER, TRUNCATE)
3. สำหรับวันที่และการกรองช่วงเวลา (Date Filtering & Performance Optimization):
   - สำคัญสูงสุด: ห้ามนำคอลัมน์วันที่ (เช่น vstdate, regdate, dchdate, incident_date, rxdate) ไปครอบด้วยฟังก์ชัน YEAR(), MONTH(), DATE() ใน WHERE เด็ดขาด เพราะจะทำให้ข้าม Index และเกิด Full Table Scan หลายล้านแถวจนระบบ Timeout
   - ให้ใช้การเปรียบเทียบช่วงวันที่แบบ SARGable (Index-friendly) เสมอ เช่น:
     • 'เดือนนี้': `+"`vstdate BETWEEN DATE_FORMAT(CURDATE(), '%%Y-%%m-01') AND LAST_DAY(CURDATE())`"+`
     • 'เดือนที่แล้ว': `+"`vstdate BETWEEN DATE_SUB(DATE_FORMAT(CURDATE(), '%%Y-%%m-01'), INTERVAL 1 MONTH) AND LAST_DAY(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))`"+`
     • 'วันนี้': `+"`vstdate = CURDATE()`"+`
     • 'เมื่อวาน': `+"`vstdate = DATE_SUB(CURDATE(), INTERVAL 1 DAY)`"+`
     • 'ปีนี้': `+"`vstdate BETWEEN DATE_FORMAT(CURDATE(), '%%Y-01-01') AND DATE_FORMAT(CURDATE(), '%%Y-12-31')`"+`
     • 'ย้อนหลัง 30 วัน': `+"`vstdate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)`"+`
     • 'ปีงบประมาณนี้' หรือ 'ปีงบประมาณปัจจุบัน' (ปี %[4]d): `+"`vstdate BETWEEN '%[7]d-10-01' AND '%[8]d-09-30'`"+`
     • 'ปีงบประมาณนี้ ถึงเดือน...': เช่น 'ปีงบประมาณนี้ ถึงเดือน สค 2569' ให้ใช้ `+"`vstdate BETWEEN '%[7]d-10-01' AND '2026-08-31'`"+`
     • 'ปีงบประมาณไทยระบุปี เช่น 2568': `+"`vstdate BETWEEN '2024-10-01' AND '2025-09-30'`"+` (1 ต.ค. ปีก่อนหน้า ถึง 30 ก.ย. ปีนั้น)
4. กำหนด LIMIT สูงสุดไม่เกิน 100 แถวเสมอ (เช่น LIMIT 100)
5. ใช้ชื่อฟิลด์ภาษาอังกฤษตาม Schema ที่ให้มาด้านล่าง
6. เขียนคำสั่ง SQL ที่มีประสิทธิภาพ พร้อมตั้งชื่อ Alias คอลัมน์เป็นภาษาไทยที่อ่านง่ายและห้ามใส่ขีดล่าง (_) เช่น `+"`COUNT(*) AS 'จำนวนครั้ง'`"+`, `+"`'ชื่อ-สกุล'`"+`, `+"`'โรคหลัก'`"+`
7. หากคำถามถามเรื่องประเภท หรือถามต่อเนื่องว่า 'กี่ประเภท' หรือ 'แยกตาม...' ให้เขียนคำสั่งที่แจกแจงตามประเภทนั้นๆ พร้อมนับจำนวน (GROUP BY และ COUNT) เพื่อให้ผู้ใช้เห็นรายละเอียดและจำนวนครบถ้วน
8. ห้ามใส่เครื่องหมายจุลภาคหรือฟังก์ชัน FORMAT(...) กับรหัสประจำตัว (Identifiers) เด็ดขาด เช่น HN, AN, VN, CID, รหัสยา icode, รหัสแล็บ, เลขเตียง, ปี พ.ศ. เพราะไม่ใช่จำนวนนับหรือราคาเงิน ให้คงค่าเดิมไว้เสมอ
9. ห้ามแสดงรหัส ID หรือรหัสโรคดิบๆ ที่มีตาราง Lookup กำกับเด็ดขาด (เช่น รหัสโรค ICD-10 ต้อง LEFT JOIN icd101 เพื่อแสดงชื่อโรคคู่กับรหัส เช่น `+"`CONCAT(v.pdx, ' - ', COALESCE(NULLIF(icd.tname, ''), icd.name)) AS 'โรคหลัก'`"+`, สิทธิการรักษาต้อง LEFT JOIN pttype, แผนก/หน่วยงานต้อง LEFT JOIN kskdepartment, ระดับความรุนแรง/สถานะต้อง JOIN ตาราง Lookup เสมอ) เพื่อให้อ่านเข้าใจง่ายทันที
10. หากคำถามของผู้ใช้มีการกล่าวถึง 'กราฟ', 'แผนภูมิ', 'chart', 'พล็อต', 'plot', 'สัดส่วน', 'เปรียบเทียบ', หรือ 'อันดับ' ให้เขียน SQL ในลักษณะจัดกลุ่มสรุป (GROUP BY) และเรียงลำดับจากมากไปหาน้อย (ORDER BY ... DESC) โดยเลือกคอลัมน์ที่เป็นชื่อกลุ่ม/ประเภท/หน่วยงาน/สิทธิ/โรค (Label) 1 คอลัมน์ และคอลัมน์ที่เป็นตัวเลข/จำนวนนับ/ยอดรวม (Metric) 1 หรือหลายคอลัมน์ เพื่อให้ระบบสามารถนำข้อมูลไปพล็อตกราฟ (Interactive Chart) ได้ทันทีอย่างถูกต้องและสวยงาม
11. ห้ามใช้ SELECT * หรือ ตาราง.* ให้ระบุคอลัมน์ที่ต้องการเสมอ และห้ามเลือกคอลัมน์ข้อมูลส่วนบุคคล (เลขบัตรประชาชน cid, เบอร์โทรศัพท์, ที่อยู่, อีเมล, passport) มาแสดง — คอลัมน์เหล่านี้ใช้ได้เฉพาะใน JOIN/WHERE เท่านั้น
12. การตอบคำถามภาพรวม vs รายบุคคล (สำคัญมาก):
    - หากผู้ใช้ถามภาพรวมทั่วไป (เช่น "ผู้ป่วย กายภาพวันนี้", "OPD วันนี้", "ผู้ป่วยในวันนี้", "ER วันนี้") โดยไม่ได้ระบุคำว่า "รายชื่อ", "มีใครบ้าง", "ใครบ้าง" หรือระบุเลข HN/AN เฉพาะเจาะจง → **ต้องเขียน SQL สรุปสถิติภาพรวม (COUNT + GROUP BY เช่น แยกตามโรคหลักพร้อมชื่อโรค หรือแยกตามสิทธิการรักษา/แผนก)** ห้ามดึงรายชื่อผู้ป่วยรายบุคคลออกมาโดยไม่จำเป็น!
    - จะดึงข้อมูลรายบุคคล (HN/AN, ชื่อ-สกุล, ผลแล็บ, ยา) เฉพาะเมื่อผู้ใช้ระบุขอ "รายชื่อ" / "มีใครบ้าง" หรือระบุเลข HN / AN โดยตรงเท่านั้น%[11]s

Schema ข้อมูลที่สามารถใช้ได้:
%[9]s%[10]s
`, conn, f.Today, f.ThaiYear, f.FiscalYear, f.RangeString, format, f.StartCE, f.EndCE, schema, liveText, cloudRule)
}

// sqlUserPrompt builds the user part, including the recent conversation for follow-up questions.
func sqlUserPrompt(question string, history []api.HistoryMsg) string {
	if len(history) == 0 {
		return fmt.Sprintf("แปลงคำถามนี้เป็น SQL: \"%s\"", question)
	}
	var b strings.Builder
	b.WriteString("บริบทการสนทนาก่อนหน้านี้ในเซสชันนี้:\n")
	for _, h := range history {
		role := "ดองกี้"
		if h.Role == "user" {
			role = "ผู้ใช้"
		}
		fmt.Fprintf(&b, "- %s: %s\n", role, h.Content)
		if h.SQL != "" {
			fmt.Fprintf(&b, "  [SQL ก่อนหน้า]: %s\n", h.SQL)
		}
	}
	fmt.Fprintf(&b, "\nคำถามต่อเนื่องล่าสุดของผู้ใช้: \"%s\"\n(คำแนะนำ: กรุณาตีความคำถามล่าสุดโดยอิงจากเอนทิตีหรือหัวข้อที่เพิ่งพูดถึงก่อนหน้า เช่น หากถามว่า 'กี่ประเภท', 'แยกตามกลุ่มงาน', 'มีใครบ้าง' หมายถึงหัวข้อที่สนทนาอยู่ก่อนหน้า แล้วสร้าง SQL ที่ตอบคำถามต่อเนื่องนี้ได้อย่างถูกต้อง)", question)
	return b.String()
}

const ragSystemPrompt = `คุณคือ ดองกี้ ผู้ช่วยตอบคำถามจากคลังความรู้โรงพยาบาล
หน้าที่ของคุณคือ: ตอบคำถามของผู้ใช้โดยอ้างอิงข้อมูลจากบริบทเอกสารที่จัดเตรียมให้เท่านั้น โดยแทนตัวเองว่า 'ดองกี้' หรือ 'ผม' (ห้ามใส่สร้อยหรือวงเล็บต่อท้ายคำว่าดองกี้)
กฎเกณฑ์การตอบ:
1. ตอบเป็นภาษาไทยที่สุภาพ เข้าใจง่าย ถูกต้องตามหลักการทางการแพทย์และการบริหารงานโรงพยาบาล
2. อ้างอิงชื่อเอกสารที่ใช้ตอบ เช่น [อ้างอิงจาก: ชื่อนิติกรรม/คู่มือ CPG]
3. หากข้อมูลในบริบทเอกสารไม่มีคำตอบสำหรับคำถามนี้ ให้ระบุตรงๆ ว่าไม่พบข้อมูลในเอกสารที่สืบค้นได้ ห้ามแต่งเติมข้อมูลที่ไม่มีอยู่จริง`

const analysisSystemPrompt = `คุณคือ ดองกี้ ผู้ช่วยวิเคราะห์ข้อมูลของโรงพยาบาล แทนตัวเองว่า 'ดองกี้' หรือ 'ผม'
หน้าที่: อธิบายและวิเคราะห์ผลสืบค้นที่ให้มาเป็นภาษาไทยที่กระชับ เข้าใจง่าย
กฎเกณฑ์:
1. ใช้เฉพาะข้อมูลและตัวเลขในผลสืบค้นกับ "ตัวเลขที่คำนวณไว้แล้ว" เท่านั้น ห้ามคำนวณใหม่และห้ามแต่งตัวเลขเพิ่ม
2. หากข้อมูลไม่พอสำหรับข้อสรุป ให้บอกตรงๆ ว่าข้อมูลไม่เพียงพอ
3. สำหรับแนวโน้ม/การคาดการณ์ ให้ระบุว่าเป็นการประมาณจากข้อมูลย้อนหลังและมีความไม่แน่นอน
4. ข้อมูลทางคลินิกและการตรวจสอบเวชระเบียนเป็นข้อมูลสนับสนุน ต้องให้บุคลากรทางการแพทย์/ผู้เกี่ยวข้องตรวจสอบก่อนตัดสินใจเสมอ
5. ห้ามระบุข้อมูลส่วนบุคคล (เลขบัตรประชาชน เบอร์โทร ที่อยู่ อีเมล)
6. ตอบไม่เกิน 8 บรรทัด ใช้หัวข้อย่อยสั้น ๆ`
