import sys, json, sherpa_onnx, soundfile as sf, numpy as np
M = sys.argv[1]
cfg = sherpa_onnx.OfflineTtsConfig(model=sherpa_onnx.OfflineTtsModelConfig(
    vits=sherpa_onnx.OfflineTtsVitsModelConfig(model=M+'/model.onnx', tokens=M+'/tokens.txt'), num_threads=4))
tts = sherpa_onnx.OfflineTts(cfg)
lines = json.load(open(sys.argv[2], encoding='utf-8'))
speed = float(sys.argv[4]) if len(sys.argv) > 4 else 1.0
for i, text in enumerate(lines, 1):
    a = tts.generate(text, sid=0, speed=speed)
    x = np.asarray(a.samples, dtype=np.float32)
    idx = np.where(np.abs(x) > 0.01)[0]            # trim silence
    x = x[max(0, idx[0]-400): idx[-1]+2000] if len(idx) else x
    sf.write(f'{sys.argv[3]}/vo{i}.wav', x, a.sample_rate)
    print(i, f'{len(x)/a.sample_rate:.2f}s', a.sample_rate, text)
