export default function Loading() {
  return <div className="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-6"><div className="h-12 animate-pulse rounded-[10px] bg-hairline" /><div className="grid grid-cols-1 gap-4 lg:grid-cols-2"><div className="flex flex-col gap-2">{Array.from({ length: 4 }).map((_, index) => <div key={index} className="h-28 animate-pulse rounded-[14px] bg-hairline" />)}</div><div className="h-[420px] animate-pulse rounded-[14px] bg-hairline lg:h-[calc(100vh-6rem)]" /></div></div>;
}
