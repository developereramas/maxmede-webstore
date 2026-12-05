import { useEffect, useRef, useState } from 'react'

/**
 * Hitung mundur ke `target` (ISO). `serverTime` (ISO, dari API) dipakai untuk mengoreksi
 * jam perangkat yang tidak tepat. `onEnd` dipanggil sekali saat waktu habis.
 */
export function useCountdown(target, serverTime, onEnd) {
  const offset = useRef(0)
  const ended = useRef(false)
  const [now, setNow] = useState(() => Date.now())

  useEffect(() => {
    offset.current = serverTime ? new Date(serverTime).getTime() - Date.now() : 0
    ended.current = false
  }, [serverTime, target])

  useEffect(() => {
    if (!target) return
    const t = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(t)
  }, [target])

  const left = target ? Math.max(0, new Date(target).getTime() - (now + offset.current)) : 0

  useEffect(() => {
    if (target && left === 0 && !ended.current) {
      ended.current = true
      onEnd?.()
    }
  }, [left, target, onEnd])

  const s = Math.floor(left / 1000)
  return { left, days: Math.floor(s / 86400), hours: Math.floor((s % 86400) / 3600), minutes: Math.floor((s % 3600) / 60), seconds: s % 60 }
}
