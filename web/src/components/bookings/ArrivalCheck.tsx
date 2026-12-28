"use client";

import { useEffect, useRef, useState, useSyncExternalStore, type FormEvent } from "react";
import { Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { formatDateRange } from "@/lib/format";

interface Arrival {
  guest_name: string;
  listing_title: string;
  start_at: string;
  end_at: string;
}

interface Detector {
  detect(source: HTMLVideoElement): Promise<{ rawValue: string }[]>;
}
type DetectorClass = new (options: { formats: string[] }) => Detector;

function detectorClass(): DetectorClass | undefined {
  return (window as unknown as { BarcodeDetector?: DetectorClass }).BarcodeDetector;
}

/** La lecture directe d'un QR existe surtout sur Android ; ailleurs, on tape la référence. */
function useCanScan(): boolean {
  return useSyncExternalStore(
    () => () => undefined,
    () => detectorClass() !== undefined && Boolean(navigator.mediaDevices?.getUserMedia),
    () => false,
  );
}

function Scanner({ onCode, onClose }: { onCode: (code: string) => void; onClose: (error?: string) => void }) {
  const video = useRef<HTMLVideoElement>(null);
  const handlers = useRef({ onCode, onClose });
  useEffect(() => {
    handlers.current = { onCode, onClose };
  });

  useEffect(() => {
    let stream: MediaStream | null = null;
    let timer: ReturnType<typeof setTimeout>;
    let active = true;

    async function start() {
      const Detector = detectorClass();
      if (!Detector) return;
      try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } });
        if (!active || !video.current) return stream.getTracks().forEach((track) => track.stop());
        video.current.srcObject = stream;
        await video.current.play();
      } catch {
        if (active) handlers.current.onClose("L’appareil photo n’est pas accessible. Tapez la référence du client.");
        return;
      }
      const detector = new Detector({ formats: ["qr_code"] });
      const scan = async () => {
        if (!active || !video.current) return;
        const [code] = await detector.detect(video.current).catch(() => []);
        if (!active) return;
        if (code) handlers.current.onCode(code.rawValue);
        else timer = setTimeout(() => void scan(), 300);
      };
      void scan();
    }
    void start();
    return () => {
      active = false;
      clearTimeout(timer);
      stream?.getTracks().forEach((track) => track.stop());
    };
  }, []);

  return (
    <div className="flex flex-col items-start gap-3">
      <video ref={video} muted playsInline aria-label="Image de l’appareil photo" className="aspect-square w-full max-w-sm rounded-xl bg-ink object-cover" />
      <button type="button" className="btn btn-secondary" onClick={() => onClose()}>
        Arrêter
      </button>
    </div>
  );
}

export function ArrivalCheck() {
  const canScan = useCanScan();
  const [scanning, setScanning] = useState(false);
  const [code, setCode] = useState("");
  const [arrival, setArrival] = useState<Arrival | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function verify(token: string) {
    setScanning(false);
    setArrival(null);
    setError(null);
    if (!token.trim()) {
      setError("Tapez la référence affichée sur le téléphone du client.");
      return;
    }
    setBusy(true);
    try {
      setArrival(await apiRequest<Arrival>("/bookings/verify-qr", "POST", { token: token.trim() }));
      setCode("");
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "La vérification a échoué. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  function submit(event: FormEvent) {
    event.preventDefault();
    void verify(code);
  }

  return (
    <section className="card flex max-w-[640px] flex-col gap-5 p-6">
      <h2 className="title-section">Vérifier une arrivée</h2>
      <p className="text-ink-soft">Scannez le code du client à son arrivée, ou tapez sa référence, pour confirmer sa réservation.</p>
      {arrival && (
        <Notice tone="success">
          Code valide : {arrival.guest_name}, {arrival.listing_title}, {formatDateRange(arrival.start_at, arrival.end_at)}. Réservation payée.
        </Notice>
      )}
      {error && <Notice tone="error">{error}</Notice>}
      {scanning ? (
        <Scanner
          onCode={(value) => void verify(value)}
          onClose={(message) => {
            setScanning(false);
            setError(message ?? null);
          }}
        />
      ) : (
        canScan && (
          <button type="button" className="btn btn-primary self-start" onClick={() => setScanning(true)}>
            Scanner le code
          </button>
        )
      )}
      <form onSubmit={submit} className="flex flex-col gap-3 sm:flex-row sm:items-end">
        <label className="field flex-1">
          Référence du client
          <input
            className="control font-mono uppercase"
            autoCapitalize="characters"
            autoComplete="off"
            placeholder="IA-XXXXXXXXXXXX"
            value={code}
            onChange={(event) => setCode(event.target.value)}
          />
        </label>
        <button type="submit" className={`btn ${canScan ? "btn-secondary" : "btn-primary"}`} disabled={busy}>
          Vérifier
        </button>
      </form>
    </section>
  );
}
