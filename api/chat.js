export default async function handler(req, res) {
  res.setHeader("Access-Control-Allow-Origin", "*");
  res.setHeader("Access-Control-Allow-Methods", "POST, OPTIONS");
  res.setHeader("Access-Control-Allow-Headers", "Content-Type");

  if (req.method === "OPTIONS") {
    return res.status(200).end();
  }

  if (req.method !== "POST") {
    return res.status(405).json({ success: false, message: "Method not allowed" });
  }

  try {
    const body = typeof req.body === "string" ? JSON.parse(req.body) : (req.body || {});
    const message = (body.message || "").trim();

    if (!message) {
      return res.status(400).json({ success: false, message: "Pesan kosong" });
    }

    const apiKey = process.env.GROQ_API_KEY;
    if (!apiKey) {
      return res.status(500).json({ success: false, message: "GROQ_API_KEY belum diatur di server" });
    }

    const groqRes = await fetch("https://api.groq.com/openai/v1/chat/completions", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Authorization": `Bearer ${apiKey}`
      },
      body: JSON.stringify({
        model: "openai/gpt-oss-20b",
        messages: [
          {
            role: "system",
            content: "Kamu adalah Asisten AI untuk Caregiver Pasien Stroke. Jawab dengan jelas, empatik, dan informatif dalam bahasa Indonesia, serta sertakan catatan bahwa ini bukan pengganti diagnosis/penanganan dokter."
          },
          {
            role: "user",
            content: message
          }
        ],
        temperature: 0.5
      })
    });

    const data = await groqRes.json();
    const reply = data?.choices?.[0]?.message?.content;

    if (!groqRes.ok || !reply) {
      return res.status(500).json({
        success: false,
        message: data?.error?.message || "Gagal mengambil respon dari AI."
      });
    }

    return res.status(200).json({ success: true, reply });
  } catch (err) {
    return res.status(500).json({ success: false, message: "Terjadi kesalahan pada server AI." });
  }
}