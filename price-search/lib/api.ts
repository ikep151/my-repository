import { SYSTEM_PROMPT } from './prompt';

// ==========================================
// デバッグ／テスト用モード
// true にすると、APIを利用せずダミーデータを返します（429エラー回避用）
// ==========================================
export const MOCK_MODE = true;


export const callGeminiAPI = async (
  apiKey: string,
  imageBase64: string | null,
  promptText: string,
  schema: any
) => {
  // モデルを安定かつ枠の大きい gemini-2.0-flash に変更
  const url = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=${apiKey}`;

  const parts: any[] = [];
  if (imageBase64) {
    parts.push({
      inlineData: {
        mimeType: 'image/jpeg',
        data: imageBase64,
      },
    });
  }
  parts.push({ text: promptText });

  const body = {
    systemInstruction: {
      parts: [{ text: SYSTEM_PROMPT }],
    },
    contents: [
      {
        role: 'user',
        parts,
      },
    ],
    generationConfig: {
      responseMimeType: 'application/json',
      responseSchema: schema,
      temperature: 0.1, // 低めの温度で決定論的に
    },
  };

  const fetchPromise = fetch(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(body),
  });

  // 30秒のタイムアウト処理
  const timeoutPromise = new Promise<Response>((_, reject) => {
    setTimeout(() => reject(new Error('リクエストがタイムアウトしました。通信環境や画像サイズを確認してください。')), 30000);
  });

  const response = await Promise.race([fetchPromise, timeoutPromise]);

  if (!response.ok) {
    const errText = await response.text();
    let detail = errText;
    try {
      const json = JSON.parse(errText);
      if (json.error && json.error.message) {
        detail = `[${json.error.status || 'ERROR'}]\n${json.error.message}`;
      }
    } catch (e) {
      // JSONパース失敗時はそのまま
    }
    console.error('Gemini API Error Detail:', detail);
    throw new Error(`${response.status} エラー:\n${detail}`);
  }

  const data = await response.json();

  const rawText = data.candidates?.[0]?.content?.parts?.[0]?.text;
  if (!rawText) {
    console.error('Empty response. Finish reason:', data.candidates?.[0]?.finishReason);
    throw new Error('応答が空でした (内容を分析できませんでした。Finish Reason: ' + data.candidates?.[0]?.finishReason + ')');
  }

  return JSON.parse(rawText);
};

// Step 1: 商品候補の取得
export const getProductCandidates = async (apiKey: string, imageBase64: string) => {
  if (MOCK_MODE) {
    return new Promise(resolve => {
      setTimeout(() => {
        resolve({
          candidates: [
            { product_name: 'Apple iPhone 15 Pro 256GB', brand: 'Apple', model: 'iPhone 15 Pro', category: 'スマートフォン', confidence: 0.98 },
            { product_name: 'Sony PlayStation 5 (CFI-2000)', brand: 'Sony', model: 'CFI-2000', category: 'ゲーム周辺機器', confidence: 0.85 },
            { product_name: 'Nintendo Switch 有機ELモデル', brand: 'Nintendo', model: 'HEG-S-KABAA', category: 'ゲーム機', confidence: 0.72 }
          ]
        });
      }, 1500);
    });
  }

  const schema = {
    type: 'OBJECT',
    properties: {
      candidates: {
        type: 'ARRAY',
        items: {
          type: 'OBJECT',
          properties: {
            product_name: { type: 'STRING' },
            brand: { type: 'STRING' },
            model: { type: 'STRING' },
            category: { type: 'STRING' },
            confidence: { type: 'NUMBER' },
          },
        },
      },
    },
    required: ['candidates'],
  };

  const prompt = '提供された画像から商品を認識し、Step1の形式で候補を出力してください。';
  return callGeminiAPI(apiKey, imageBase64, prompt, schema);
};

// Step 2, 4, 5: 状態評価を踏まえた最終価格決定
export const getFinalPrice = async (
  apiKey: string,
  imageBase64: string,
  selectedCandidate: any,
  condition: string
) => {
  if (MOCK_MODE) {
    return new Promise(resolve => {
      setTimeout(() => {
        const ratio = condition === '美品' ? 1.0 : condition === '良好' ? 0.8 : 0.6;
        const basePrice = 50000;
        resolve({
          step2: { normalized_name: selectedCandidate.product_name, search_keywords: [selectedCandidate.brand, selectedCandidate.model, '中古', '最安値'] },
          step3: { condition: condition, price_adjustment_ratio: ratio, reason: `${condition}であることを考慮し、基本価格から${ratio * 100}%に補正しました。` },
          step4: { min_price: basePrice * 0.7, max_price: basePrice * 1.3, median_price: basePrice, recommended_range: [basePrice * 0.9 * ratio, basePrice * 1.1 * ratio], confidence: 0.9 },
          step5: { final_price: Math.floor(basePrice * ratio), reason: `市場の平均取引価格（${basePrice}円）を基準に、商品の状態（${condition}）を加味して算出しました。` }
        });
      }, 2000);
    });
  }

  const schema = {
    type: 'OBJECT',
    properties: {
      step2: {
        type: 'OBJECT',
        properties: {
          normalized_name: { type: 'STRING' },
          search_keywords: {
            type: 'ARRAY',
            items: { type: 'STRING' },
          },
        },
      },
      step3: {
        type: 'OBJECT',
        properties: {
          condition: { type: 'STRING' },
          price_adjustment_ratio: { type: 'NUMBER' },
          reason: { type: 'STRING' },
        },
      },
      step4: {
        type: 'OBJECT',
        properties: {
          min_price: { type: 'NUMBER' },
          max_price: { type: 'NUMBER' },
          median_price: { type: 'NUMBER' },
          recommended_range: {
            type: 'ARRAY',
            items: { type: 'NUMBER' },
          },
          confidence: { type: 'NUMBER' },
        },
      },
      step5: {
        type: 'OBJECT',
        properties: {
          final_price: { type: 'NUMBER' },
          reason: { type: 'STRING' },
        },
      },
    },
    required: ['step2', 'step3', 'step4', 'step5'],
  };

  const prompt = `以下の情報を元に、Step2（正規化）、Step3（状態評価）、Step4（相場分析）、Step5（価格決定）を一気に実行し、結果を出力してください。
  ■ 画像（参考用）を添付しています。
  ■ 選択された商品候補: ${JSON.stringify(selectedCandidate)}
  ■ ユーザーが指定した状態: ${condition}
  `;

  return callGeminiAPI(apiKey, imageBase64, prompt, schema);
};
